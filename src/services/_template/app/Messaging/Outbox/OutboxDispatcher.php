<?php

namespace App\Messaging\Outbox;

use App\Messaging\Models\OutboxMessage;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

/**
 * Reference at-least-once relay. The callback should publish to the broker;
 * consumers must be idempotent because a crash after publish can cause replay.
 */
final class OutboxDispatcher
{
    public function dispatchBatch(
        callable $publish,
        int $limit = 100,
        int $maxAttempts = 5,
        int $baseDelaySeconds = 1,
        int $maxDelaySeconds = 60,
        int $leaseSeconds = 30,
    ): int {
        if ($limit < 1 || $maxAttempts < 1 || $baseDelaySeconds < 1
            || $maxDelaySeconds < $baseDelaySeconds || $leaseSeconds < 1) {
            throw new InvalidArgumentException('Outbox limits and delays must be positive and ordered.');
        }

        $messages = $this->claim($limit, $maxAttempts, $leaseSeconds);
        $published = 0;

        foreach ($messages as $message) {
            try {
                $publish($message->envelope);

                OutboxMessage::query()
                    ->whereKey($message->getKey())
                    ->whereNull('published_at')
                    ->update([
                        'published_at' => Carbon::now(),
                        'locked_until' => null,
                        'last_error' => null,
                        'updated_at' => Carbon::now(),
                    ]);
                $published++;
            } catch (Throwable $exception) {
                $this->recordFailure($message, $exception, $maxAttempts, $baseDelaySeconds, $maxDelaySeconds);
            }
        }

        return $published;
    }

    public function replayDeadLettered(int $messageId, string $actorId, string $reason): void
    {
        $actorId = trim($actorId);
        $reason = trim($reason);
        if ($actorId === '' || $reason === '') {
            throw new InvalidArgumentException('An actor and reason are required to replay a dead-lettered event.');
        }

        DB::transaction(function () use ($messageId, $actorId, $reason): void {
            $message = OutboxMessage::query()->lockForUpdate()->findOrFail($messageId);
            if ($message->published_at !== null || $message->dead_lettered_at === null) {
                throw new DomainException('Only an unpublished dead-lettered event can be replayed.');
            }

            $now = Carbon::now();
            DB::table('outbox_replay_audits')->insert([
                'event_id' => $message->event_id,
                'actor_id' => $actorId,
                'reason' => $reason,
                'requested_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $message->forceFill([
                'attempts' => 0,
                'available_at' => $now,
                'locked_until' => null,
                'dead_lettered_at' => null,
                'last_error' => null,
            ])->save();
        });
    }

    /** @return list<OutboxMessage> */
    private function claim(int $limit, int $maxAttempts, int $leaseSeconds): array
    {
        return DB::transaction(function () use ($limit, $maxAttempts, $leaseSeconds): array {
            $now = Carbon::now();

            // A worker that crashed on its last permitted attempt eventually
            // moves the message to the dead-letter state after its lease ends.
            OutboxMessage::query()
                ->whereNull('published_at')
                ->whereNull('dead_lettered_at')
                ->where('attempts', '>=', $maxAttempts)
                ->where(function ($query) use ($now): void {
                    $query->whereNull('locked_until')->orWhere('locked_until', '<=', $now);
                })
                ->update([
                    'dead_lettered_at' => $now,
                    'locked_until' => null,
                    'last_error' => DB::raw("COALESCE(last_error, 'Maximum delivery attempts exhausted')"),
                    'updated_at' => $now,
                ]);

            $messages = OutboxMessage::query()
                ->whereNull('published_at')
                ->whereNull('dead_lettered_at')
                ->where('attempts', '<', $maxAttempts)
                ->where('available_at', '<=', $now)
                ->where(function ($query) use ($now): void {
                    $query->whereNull('locked_until')->orWhere('locked_until', '<=', $now);
                })
                ->orderBy('id')
                ->lockForUpdate()
                ->limit($limit)
                ->get();

            foreach ($messages as $message) {
                $message->attempts++;
                $message->locked_until = $now->copy()->addSeconds($leaseSeconds);
                $message->save();
            }

            return $messages->all();
        });
    }

    private function recordFailure(
        OutboxMessage $message,
        Throwable $exception,
        int $maxAttempts,
        int $baseDelaySeconds,
        int $maxDelaySeconds,
    ): void {
        $attempts = (int) $message->attempts;
        $backoff = $baseDelaySeconds * (2 ** min(max(0, $attempts - 1), 20));
        $deadLetteredAt = $attempts >= $maxAttempts ? Carbon::now() : null;

        OutboxMessage::query()
            ->whereKey($message->getKey())
            ->update([
                'available_at' => Carbon::now()->addSeconds(min($backoff, $maxDelaySeconds)),
                'locked_until' => null,
                'dead_lettered_at' => $deadLetteredAt,
                'last_error' => substr($exception->getMessage(), 0, 2000),
                'updated_at' => Carbon::now(),
            ]);
    }
}
