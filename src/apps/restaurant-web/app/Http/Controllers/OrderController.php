<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderWorkflow;
use App\Tenancy\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function publicCatalog(): View
    {
        $tenant = app(TenantManager::class)->tenant();
        abort_if($tenant === null, 404);

        return view('orders.public-catalog', [
            'tenant' => $tenant,
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function checkout(Request $request): RedirectResponse
    {
        abort_if(app(TenantManager::class)->id() === null, 404);

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'required_without:customer_phone', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'required_without:customer_email', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $this->persistOrder($data, [
            'name' => $data['customer_name'],
            'email' => $data['customer_email'] ?? null,
            'phone' => $data['customer_phone'] ?? null,
        ]);

        return redirect('/menu')->with('status', __('Order received.'));
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:'.implode(',', Order::STATUSES)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $toExclusive = isset($filters['to'])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $filters['to'])->addDay()
            : null;

        $orders = Order::query()
            ->with('customer')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where('created_at', '>=', $from.' 00:00:00'))
            ->when($toExclusive, fn ($query, $to) => $query->where('created_at', '<', $to))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('orders.index', compact('orders', 'filters'));
    }

    public function create(): View
    {
        $selectedCustomerId = old('customer_id');
        $selectedCustomer = is_scalar($selectedCustomerId)
            ? Customer::query()->whereKey($selectedCustomerId)->first()
            : null;

        return view('orders.create', [
            'selectedCustomer' => $selectedCustomer,
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $order = $this->persistOrder($request->validated());

        return to_route('orders.show', $order)->with('status', 'Pedido creado.');
    }

    public function cashierBoard(): View
    {
        return $this->board('cashier');
    }

    public function kitchenBoard(): View
    {
        return $this->board('kitchen');
    }

    public function show(Order $order): View
    {
        $order->load(['customer', 'items.product']);

        return view('orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order, OrderWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:'.implode(',', Order::STATUSES)]]);
        Gate::authorize('updateStatus', [$order, $data['status']]);
        $workflow->transition($order, $data['status']);

        return to_route('orders.show', $order)->with('status', 'Estado del pedido actualizado.');
    }

    private function board(string $board): View
    {
        $orders = Order::query()
            ->with(['customer', 'items.product'])
            ->whereIn('status', ['pending', 'preparing', 'ready'])
            ->latest()
            ->paginate(25);

        return view('orders.board', compact('board', 'orders'));
    }

    /** @param array<string, mixed> $data
     * @param  array{name: string, email: ?string, phone: ?string}|null  $guestCustomer
     */
    private function persistOrder(array $data, ?array $guestCustomer = null): Order
    {
        $tenantId = app(TenantManager::class)->id();
        abort_if($tenantId === null, 404);
        $productIds = collect($data['items'])->pluck('product_id')->unique()->sort()->values();

        return DB::transaction(function () use ($data, $guestCustomer, $productIds, $tenantId): Order {
            $customer = $guestCustomer === null
                ? Customer::query()->whereKey($data['customer_id'])->where('tenant_id', $tenantId)->firstOrFail()
                : Customer::create($guestCustomer);

            $products = Product::query()
                ->whereKey($productIds->all())
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== $productIds->count()) {
                abort(404);
            }

            $totalCents = 0;
            $lines = [];
            foreach (collect($data['items'])->groupBy('product_id') as $productId => $productLines) {
                $product = $products->get($productId);
                $quantity = (int) $productLines->sum('quantity');
                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => __('Not enough stock for :product.', ['product' => $product->name]),
                    ]);
                }

                $unitCents = $this->toCents($product->price);
                $subtotalCents = $unitCents * $quantity;
                $totalCents += $subtotalCents;
                $lines[] = [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $this->fromCents($unitCents),
                    'subtotal' => $this->fromCents($subtotalCents),
                ];
            }

            $order = Order::create([
                'customer_id' => $customer->id,
                'status' => 'pending',
                'total' => $this->fromCents($totalCents),
                'inventory_reserved' => true,
            ]);
            $order->items()->createMany($lines);

            foreach ($lines as $line) {
                $products->get($line['product_id'])->decrement('stock', $line['quantity']);
            }

            return $order;
        }, 3);
    }

    private function toCents(string $amount): int
    {
        [$units, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $units * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
