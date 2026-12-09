<?php

namespace App\Messaging\Outbox;

use App\Messaging\Models\OutboxMessage;
use DateTimeImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use stdClass;
use Throwable;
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

        $requiredFields = [
            'event_id', 'type', 'schema_version', 'tenant_id', 'aggregate_id', 'occurred_at',
            'correlation_id', 'causation_id', 'payload',
        ];
        if (array_diff($requiredFields, array_keys($envelope)) !== [] || array_diff(array_keys($envelope), $requiredFields) !== []) {
            throw new InvalidArgumentException('The event envelope must match the shared v1 envelope schema.');
        }

        foreach (['event_id', 'tenant_id', 'aggregate_id', 'correlation_id', 'causation_id'] as $field) {
            if (! is_string($envelope[$field] ?? null) || trim($envelope[$field]) === '') {
                throw new InvalidArgumentException("The event envelope requires a non-empty {$field}.");
            }
        }

        if (! is_string($envelope['type']) || ! preg_match('/^[a-z][A-Za-z0-9]*(?:\.[A-Za-z0-9]+)*\.v[1-9][0-9]*$/D', $envelope['type'])) {
            throw new InvalidArgumentException('The event type must be versioned using the shared naming convention.');
        }

        if (! is_int($envelope['schema_version']) || $envelope['schema_version'] < 1) {
            throw new InvalidArgumentException('The event schema_version must be a positive integer.');
        }

        if (! is_string($envelope['occurred_at']) || ! $this->isDateTime($envelope['occurred_at'])) {
            throw new InvalidArgumentException('The event occurred_at must be an RFC 3339 date-time.');
        }

        $payload = $envelope['payload'];
        if (! ($payload instanceof stdClass) && (! is_array($payload) || $payload === [] || array_is_list($payload))) {
            throw new InvalidArgumentException('The event payload must be a JSON object.');
        }

        return OutboxMessage::query()->create([
            'event_id' => $envelope['event_id'],
            'event_type' => $envelope['type'],
            'aggregate_id' => $envelope['aggregate_id'],
            'envelope' => $envelope,
            'available_at' => Carbon::now(),
        ]);
    }

    private function isDateTime(string $value): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/D', $value)) {
            return false;
        }

        try {
            $date = new DateTimeImmutable($value);
        } catch (Throwable) {
            return false;
        }

        return $date->format('Y-m-d\TH:i:s') === substr($value, 0, 19);
    }
}
