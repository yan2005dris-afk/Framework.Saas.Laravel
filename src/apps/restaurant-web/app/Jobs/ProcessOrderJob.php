<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\OrderEvent;
use App\Tenancy\TenantManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Procesa en segundo plano (cola Redis) un evento de pedido.
 *
 * Deja una fila idempotente en order_events por (order_id, event), de modo que
 * los reintentos no duplican el trabajo y la API puede consultar el resultado.
 */
class ProcessOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 30;

    /** @param array<string, mixed> $payload */
    public function __construct(
        public int $orderId,
        public string $event,
        public array $payload = [],
    ) {}

    public function handle(): void
    {
        $order = Order::query()->withoutGlobalScopes()->with('tenant')->find($this->orderId);

        if ($order === null || $order->tenant === null) {
            return;
        }

        $tenancy = app(TenantManager::class);
        // Restaura el contexto previo: en un worker es null, pero con la cola
        // sync (tests o ejecución en línea) puede haber una petición en curso.
        $previous = $tenancy->tenant();
        $tenancy->setTenant($order->tenant);

        try {
            OrderEvent::query()->updateOrCreate(
                ['order_id' => $order->id, 'event' => $this->event],
                [
                    'tenant_id' => $order->tenant_id,
                    'payload' => $this->payload,
                    'processed_at' => now(),
                ],
            );
        } finally {
            if ($previous === null) {
                $tenancy->clear();
            } else {
                $tenancy->setTenant($previous);
            }
        }
    }
}
