<?php

namespace App\Services;

use App\Jobs\ProcessOrderJob;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Support\Money;
use App\Tenancy\TenantManager;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Crea un pedido con precios del servidor y reserva de stock.
 *
 * Compartido por el flujo web y la API de pedidos para que ambos apliquen las
 * mismas reglas de tenant, precisión de centavos y bloqueo de inventario.
 */
class OrderCreator
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array{name: string, email: ?string, phone: ?string}|null  $guestCustomer
     */
    public function create(array $data, ?array $guestCustomer = null): Order
    {
        $tenantId = $this->currentTenantId();
        $productIds = $this->productIds($data);

        return DB::transaction(function () use ($data, $guestCustomer, $productIds, $tenantId): Order {
            $customer = $this->resolveCustomer($data, $guestCustomer, $tenantId);
            $products = $this->lockProducts($productIds, $tenantId);
            [$lines, $totalCents] = $this->buildLines($data['items'], $products);

            $order = $this->persistOrder($customer, $lines, $totalCents);
            $this->decrementStock($products, $lines);

            // Se encola dentro de la transacción: la cola lo publica solo cuando
            // la base de datos confirma, nunca para un pedido revertido.
            ProcessOrderJob::dispatch($order->id, 'order.created')->afterCommit();

            return $order;
        }, 3);
    }

    private function currentTenantId(): int
    {
        $tenantId = app(TenantManager::class)->id();
        abort_if($tenantId === null, 404);

        return $tenantId;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, int>
     */
    private function productIds(array $data): Collection
    {
        return collect($data['items'])->pluck('product_id')->unique()->sort()->values();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{name: string, email: ?string, phone: ?string}|null  $guestCustomer
     */
    private function resolveCustomer(array $data, ?array $guestCustomer, int $tenantId): Customer
    {
        if ($guestCustomer !== null) {
            return Customer::create($guestCustomer);
        }

        return Customer::query()
            ->whereKey($data['customer_id'])
            ->where('tenant_id', $tenantId)
            ->firstOrFail();
    }

    /**
     * Bloquea los productos del tenant en orden estable para evitar deadlocks.
     *
     * @param  Collection<int, int>  $productIds
     * @return Collection<int, Product>
     */
    private function lockProducts(Collection $productIds, int $tenantId): Collection
    {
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

        return $products;
    }

    /**
     * Agrupa las líneas pedidas, valida stock y calcula todo en centavos.
     *
     * @param  array<int, array{product_id: int|string, quantity: int|string}>  $items
     * @param  Collection<int, Product>  $products
     * @return array{0: list<array<string, mixed>>, 1: int}
     */
    private function buildLines(array $items, Collection $products): array
    {
        $totalCents = 0;
        $lines = [];

        foreach (collect($items)->groupBy('product_id') as $productId => $productLines) {
            $product = $products->get($productId);
            $quantity = (int) $productLines->sum('quantity');
            $this->assertStock($product, $quantity);

            $unitCents = Money::toCents((string) $product->price);
            $subtotalCents = $unitCents * $quantity;
            $totalCents += $subtotalCents;
            $lines[] = [
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => Money::fromCents($unitCents),
                'subtotal' => Money::fromCents($subtotalCents),
            ];
        }

        return [$lines, $totalCents];
    }

    private function assertStock(Product $product, int $quantity): void
    {
        if ($product->stock < $quantity) {
            throw ValidationException::withMessages([
                'items' => __('Not enough stock for :product.', ['product' => $product->name]),
            ]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     */
    private function persistOrder(Customer $customer, array $lines, int $totalCents): Order
    {
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'total' => Money::fromCents($totalCents),
            'inventory_reserved' => true,
        ]);
        $order->items()->createMany($lines);

        return $order;
    }

    /**
     * @param  Collection<int, Product>  $products
     * @param  list<array<string, mixed>>  $lines
     */
    private function decrementStock(Collection $products, array $lines): void
    {
        foreach ($lines as $line) {
            $products->get($line['product_id'])->decrement('stock', $line['quantity']);
        }
    }
}
