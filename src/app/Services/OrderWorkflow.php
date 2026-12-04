<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderWorkflow
{
    private const TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['preparing', 'cancelled'],
        'preparing' => ['shipped', 'cancelled'],
        'shipped' => [],
        'cancelled' => [],
    ];

    public function transition(Order $order, string $to): Order
    {
        return DB::transaction(function () use ($order, $to): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($to, self::TRANSITIONS[$lockedOrder->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => "No se permite cambiar el pedido de {$lockedOrder->status} a {$to}.",
                ]);
            }

            if ($to === 'confirmed' || ($to === 'cancelled' && in_array($lockedOrder->status, ['confirmed', 'preparing'], true))) {
                $this->mutateInventory($lockedOrder, $to === 'confirmed' ? -1 : 1);
            }

            $lockedOrder->update(['status' => $to]);

            return $lockedOrder->refresh();
        }, 3);
    }

    private function mutateInventory(Order $order, int $direction): void
    {
        $items = $order->items()->orderBy('product_id')->get();
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['status' => 'No se puede cambiar un pedido sin líneas.']);
        }

        $quantities = $items->groupBy('product_id')->map(fn ($lines) => $lines->sum('quantity'));
        $products = Product::query()
            ->whereKey($quantities->keys())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($products->count() !== $quantities->count()) {
            throw ValidationException::withMessages(['status' => 'No se encontró todo el inventario del pedido.']);
        }

        foreach ($quantities as $productId => $quantity) {
            $product = $products->get($productId);

            if ($direction < 0 && $product->stock < $quantity) {
                throw ValidationException::withMessages([
                    'status' => "Stock insuficiente para {$product->name}; disponible: {$product->stock}.",
                ]);
            }

            if ($direction > 0 && $product->stock + $quantity > 2147483647) {
                throw ValidationException::withMessages([
                    'status' => "No se puede reponer el stock de {$product->name} por límite de inventario.",
                ]);
            }
        }

        foreach ($quantities as $productId => $quantity) {
            if ($direction < 0) {
                $products->get($productId)->decrement('stock', $quantity);
            } else {
                $products->get($productId)->increment('stock', $quantity);
            }
        }
    }
}
