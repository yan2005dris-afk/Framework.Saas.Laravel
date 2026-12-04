<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Contact;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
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
            ->with('contact')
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
        return view('orders.create', [
            'contacts' => Contact::query()->orderBy('name')->get(),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $productIds = collect($data['items'])->pluck('product_id')->unique()->sort()->values();

        $order = DB::transaction(function () use ($data, $productIds): Order {
            $products = Product::query()
                ->whereKey($productIds->all())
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
                $quantity = $productLines->sum('quantity');
                $unitCents = $this->toCents($product->price);
                $subtotalCents = $unitCents * (int) $quantity;
                $totalCents += $subtotalCents;
                $lines[] = [
                    'product_id' => $product->id,
                    'quantity' => (int) $quantity,
                    'unit_price' => $this->fromCents($unitCents),
                    'subtotal' => $this->fromCents($subtotalCents),
                ];
            }

            $order = Order::create([
                'contact_id' => $data['contact_id'],
                'status' => 'pending',
                'total' => $this->fromCents($totalCents),
            ]);
            $order->items()->createMany($lines);

            return $order;
        }, 3);

        return to_route('orders.show', $order)->with('status', 'Pedido creado.');
    }

    public function show(Order $order): View
    {
        $order->load(['contact', 'items.product']);

        return view('orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order, OrderWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:'.implode(',', Order::STATUSES)]]);
        Gate::authorize('updateStatus', [$order, $data['status']]);
        $workflow->transition($order, $data['status']);

        return to_route('orders.show', $order)->with('status', 'Estado del pedido actualizado.');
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
