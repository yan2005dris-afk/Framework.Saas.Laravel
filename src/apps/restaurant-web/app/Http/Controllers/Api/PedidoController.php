<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderCreator;
use App\Services\OrderWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API de pedidos multitenant.
 *
 * El tenant nunca se lee del body: lo fija AuthenticateApiToken a partir del
 * JWT y el global scope de los modelos limita todas las consultas.
 */
class PedidoController extends Controller
{
    public function store(Request $request, OrderCreator $creator): JsonResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $order = $creator->create($data, [
            'name' => $data['customer_name'],
            'email' => $data['customer_email'] ?? null,
            'phone' => $data['customer_phone'] ?? null,
        ]);

        return response()->json($this->resource($order), 201);
    }

    public function show(Order $order): JsonResponse
    {
        return response()->json($this->resource($order));
    }

    public function updateStatus(Request $request, Order $order, OrderWorkflow $workflow): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', Order::STATUSES)],
        ]);

        $order = $workflow->transition($order, $data['status']);

        return response()->json($this->resource($order->refresh()));
    }

    /** @return array<string, mixed> */
    private function resource(Order $order): array
    {
        $order->loadMissing(['customer', 'items.product', 'events']);
        $processedAt = $order->events->pluck('processed_at')->filter()->max();

        return [
            'id' => $order->id,
            'status' => $order->status,
            'total' => $order->total,
            'inventory_reserved' => $order->inventory_reserved,
            'customer' => [
                'id' => $order->customer?->id,
                'name' => $order->customer?->name,
                'email' => $order->customer?->email,
                'phone' => $order->customer?->phone,
            ],
            'items' => $order->items->map(fn ($item): array => [
                'product_id' => $item->product_id,
                'product' => $item->product?->name,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'subtotal' => $item->subtotal,
            ])->values(),
            'events' => $order->events->sortBy('id')->values()->map(fn ($event): array => [
                'event' => $event->event,
                'processed_at' => $event->processed_at?->toIso8601String(),
            ]),
            'processed_at' => $processedAt?->toIso8601String(),
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }
}
