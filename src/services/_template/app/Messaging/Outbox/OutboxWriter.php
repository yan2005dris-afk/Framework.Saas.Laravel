<?php

namespace App\Messaging\Outbox;

use App\Messaging\Models\OutboxMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

final class OutboxWriter
{
    /**
     * Persist an event envelope on the same connection as the domain write.
     * Call this inside the domain operation's DB::transaction() closure.
     */
    public function record(array $envelope): OutboxMessage
    {
        if (DB::connection()->transactionLevel() < 1) {
            throw new LogicException('Outbox records must share a transaction with the domain write.');
        }

        foreach (['event_id', 'type', 'aggregate_id'] as $field) {
            if (! is_string($envelope[$field] ?? null) || trim($envelope[$field]) === '') {
                throw new InvalidArgumentException("The event envelope requires a non-empty {$field}.");
            }
        }

        return OutboxMessage::query()->create([
            'event_id' => $envelope['event_id'],
            'event_type' => $envelope['type'],
            'aggregate_id' => $envelope['aggregate_id'],
            'envelope' => $envelope,
            'available_at' => Carbon::now(),
        ]);
    }
}
