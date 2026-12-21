<?php

namespace App\Services;

use App\Jobs\ProcessOrderJob;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderWorkflow
{
    private const TRANSITIONS = [
        'pending' => ['preparing', 'cancelled'],
        'preparing' => ['ready', 'cancelled'],
        'ready' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function transition(Order $order, string $to): Order
    {
        return DB::transaction(function () use ($order, $to): Order {
            $lockedOrder = Order::query()
                ->where('tenant_id', $order->tenant_id)
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (! in_array($to, self::TRANSITIONS[$lockedOrder->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => "No se permite cambiar el pedido de {$lockedOrder->status} a {$to}.",
                ]);
            }

            if ($to === 'cancelled' && $lockedOrder->inventory_reserved) {
                $this->restoreInventory($lockedOrder);
            }

            $updates = ['status' => $to];
            if (in_array($to, ['cancelled', 'completed'], true)) {
                $updates['inventory_reserved'] = false;
            }
            $lockedOrder->update($updates);

            // Igual que en OrderCreator: el job se publica solo tras el commit.
            ProcessOrderJob::dispatch($lockedOrder->id, 'order.status_changed', ['status' => $to])->afterCommit();

            return $lockedOrder->refresh();
        }, 3);
    }

    private function restoreInventory(Order $order): void
    {
        $items = $order->items()->orderBy('product_id')->get();
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['status' => 'No se puede cambiar un pedido sin líneas.']);
        }

        $quantities = $items->groupBy('product_id')->map(fn ($lines) => $lines->sum('quantity'));
        $products = Product::query()
            ->whereKey($quantities->keys())
            ->where('tenant_id', $order->tenant_id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($products->count() !== $quantities->count()) {
            throw ValidationException::withMessages(['status' => 'No se encontró todo el inventario del pedido.']);
        }

        foreach ($quantities as $productId => $quantity) {
            $product = $products->get($productId);

            if ($product->stock + $quantity > 2147483647) {
                throw ValidationException::withMessages([
                    'status' => "No se puede reponer el stock de {$product->name} por límite de inventario.",
                ]);
            }
        }

        foreach ($quantities as $productId => $quantity) {
            $products->get($productId)->increment('stock', $quantity);
        }
    }
}
