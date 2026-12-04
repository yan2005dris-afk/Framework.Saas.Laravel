<?php

namespace App\Messaging\Inbox;

use App\Messaging\Models\InboxMessage;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Throwable;

/**
 * Atomically records an event and runs its handler; true means processed,
 * false means a matching delivery had already been processed.
 */
final class InboxProcessor
{
    public function process(string $consumerId, array $envelope, callable $handler): bool
    {
        $eventId = $envelope['event_id'] ?? null;
        if (trim($consumerId) === '' || ! is_string($eventId) || trim($eventId) === '') {
            throw new InvalidArgumentException('Consumer ID and event_id must be non-empty strings.');
        }

        $hash = hash('sha256', json_encode($this->canonicalize($envelope), JSON_THROW_ON_ERROR));

        try {
            DB::transaction(function () use ($consumerId, $eventId, $hash, $envelope, $handler): void {
                try {
                    InboxMessage::query()->create([
                        'consumer_id' => $consumerId,
                        'event_id' => $eventId,
                        'envelope_hash' => $hash,
                        'processed_at' => Carbon::now(),
                    ]);
                } catch (QueryException $exception) {
                    if ($this->isInboxUniqueViolation($exception)) {
                        throw new DuplicateInboxDelivery($exception);
                    }

                    throw $exception;
                }

                $handler($envelope);
            });

            return true;
        } catch (DuplicateInboxDelivery $duplicate) {
            $existing = InboxMessage::query()
                ->where('consumer_id', $consumerId)
                ->where('event_id', $eventId)
                ->first();

            if ($existing === null) {
                throw new LogicException('Duplicate inbox row disappeared after rollback.', previous: $duplicate);
            }

            if (! hash_equals($existing->envelope_hash, $hash)) {
                throw new DomainException('An event_id was redelivered with a different envelope.', previous: $duplicate);
            }

            return false;
        }
    }

    private function isInboxUniqueViolation(QueryException $exception): bool
    {
        $state = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $message = strtolower($exception->getMessage());

        return $state === '23505'
            || (($state === '23000') && (
                str_contains($message, 'inbox_consumer_event_unique')
                || str_contains($message, 'inbox_messages.consumer_id')
            ));
    }

    private function canonicalize(array $value): array
    {
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->canonicalize($item);
            }
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}

final class DuplicateInboxDelivery extends RuntimeException
{
    public function __construct(Throwable $previous)
    {
        parent::__construct('Inbox event already processed.', previous: $previous);
    }
}
