<?php

namespace Tests\Feature\OutboxInbox;

use App\Messaging\Models\OutboxMessage;
use App\Messaging\Outbox\OutboxDispatcher;
use App\Messaging\Outbox\OutboxWriter;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class OutboxDeliveryTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('test_domain_records');
        Schema::create('test_domain_records', function (Blueprint $table): void {
            $table->id();
            $table->string('record_key')->unique();
        });
    }

    public function test_domain_write_and_outbox_record_roll_back_together(): void
    {
        try {
            DB::transaction(function (): void {
                DB::table('test_domain_records')->insert(['record_key' => 'order-1']);
                app(OutboxWriter::class)->record($this->event('order-1'));
                throw new RuntimeException('Simulated failure before commit.');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated failure before commit.', $exception->getMessage());
        }

        $this->assertDatabaseCount('test_domain_records', 0);
        $this->assertDatabaseCount('outbox_messages', 0);
    }

    public function test_outbox_writer_rejects_calls_without_a_domain_transaction(): void
    {
        $this->expectException(LogicException::class);

        app(OutboxWriter::class)->record($this->event('order-precondition'));
    }

    public function test_outbox_retries_a_failed_publish_then_acknowledges_success(): void
    {
        $start = Carbon::parse('2026-12-04 12:00:00 UTC');
        Carbon::setTestNow($start);
        DB::transaction(fn () => app(OutboxWriter::class)->record($this->event('order-3')));

        try {
            $dispatcher = app(OutboxDispatcher::class);
            $this->assertSame(0, $dispatcher->dispatchBatch(
                static function (): void {
                    throw new RuntimeException('Broker unavailable.');
                },
                baseDelaySeconds: 2,
            ));

            $pending = OutboxMessage::query()->firstOrFail();
            $this->assertSame(1, $pending->attempts);
            $this->assertSame('Broker unavailable.', $pending->last_error);
            $this->assertSame($start->copy()->addSeconds(2)->timestamp, $pending->available_at->timestamp);
            $this->assertNull($pending->published_at);

            Carbon::setTestNow($start->copy()->addSeconds(2));
            $this->assertSame(1, $dispatcher->dispatchBatch(static function (array $event): void {
                if ($event['aggregate_id'] !== 'order-3') {
                    throw new RuntimeException('Unexpected event delivered.');
                }
            }));

            $delivered = OutboxMessage::query()->firstOrFail();
            $this->assertSame(2, $delivered->attempts);
            $this->assertNotNull($delivered->published_at);
            $this->assertNull($delivered->last_error);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_outbox_moves_a_message_to_dead_letter_after_bounded_attempts(): void
    {
        $start = Carbon::parse('2026-12-04 13:00:00 UTC');
        Carbon::setTestNow($start);
        DB::transaction(fn () => app(OutboxWriter::class)->record($this->event('order-4')));

        try {
            $dispatcher = app(OutboxDispatcher::class);
            $fail = static function (): void {
                throw new RuntimeException('Broker unavailable.');
            };

            $this->assertSame(0, $dispatcher->dispatchBatch($fail, maxAttempts: 2, baseDelaySeconds: 1));
            Carbon::setTestNow($start->copy()->addSecond());
            $this->assertSame(0, $dispatcher->dispatchBatch($fail, maxAttempts: 2, baseDelaySeconds: 1));

            $deadLetter = OutboxMessage::query()->firstOrFail();
            $this->assertSame(2, $deadLetter->attempts);
            $this->assertNotNull($deadLetter->dead_lettered_at);
            $this->assertNull($deadLetter->published_at);

            Carbon::setTestNow($start->copy()->addMinutes(1));
            $this->assertSame(0, $dispatcher->dispatchBatch(static function (): void {}));
            $this->assertSame(2, $deadLetter->fresh()->attempts);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dead_letter_replay_rejects_missing_actor(): void
    {
        DB::transaction(fn () => app(OutboxWriter::class)->record($this->event('order-replay')));
        $dispatcher = app(OutboxDispatcher::class);
        $dispatcher->dispatchBatch(static function (): void {
            throw new RuntimeException('Broker unavailable.');
        }, maxAttempts: 1);
        $message = OutboxMessage::query()->firstOrFail();

        $this->expectException(\InvalidArgumentException::class);
        $dispatcher->replayDeadLettered($message->id, '', 'operator requested retry');
    }

    public function test_dead_letter_replay_rejects_missing_reason(): void
    {
        DB::transaction(fn () => app(OutboxWriter::class)->record($this->event('order-replay')));
        app(OutboxDispatcher::class)->dispatchBatch(static function (): void {
            throw new RuntimeException('Broker unavailable.');
        }, maxAttempts: 1);
        $message = OutboxMessage::query()->firstOrFail();

        $this->expectException(\InvalidArgumentException::class);
        app(OutboxDispatcher::class)->replayDeadLettered($message->id, 'operator-7', ' ');
    }

    public function test_dead_letter_replay_audit_and_reset_are_atomic(): void
    {
        DB::transaction(fn () => app(OutboxWriter::class)->record($this->event('order-replay')));
        app(OutboxDispatcher::class)->dispatchBatch(static function (): void {
            throw new RuntimeException('Broker unavailable.');
        }, maxAttempts: 1);
        $message = OutboxMessage::query()->firstOrFail();

        app(OutboxDispatcher::class)->replayDeadLettered($message->id, 'operator-7', 'Broker recovered');

        $this->assertDatabaseHas('outbox_replay_audits', [
            'event_id' => $message->event_id,
            'actor_id' => 'operator-7',
            'reason' => 'Broker recovered',
        ]);
        $replayed = $message->fresh();
        $this->assertSame(0, $replayed->attempts);
        $this->assertNull($replayed->dead_lettered_at);
        $this->assertNull($replayed->last_error);
        $this->assertNotNull($replayed->available_at);
    }

    private function event(string $aggregateId): array
    {
        return [
            'event_id' => 'evt-'.$aggregateId, 'type' => 'orders.created.v1', 'schema_version' => 1,
            'tenant_id' => 'tenant-test', 'aggregate_id' => $aggregateId,
            'occurred_at' => '2026-12-04T00:00:00Z', 'correlation_id' => 'correlation-'.$aggregateId,
            'causation_id' => 'command-'.$aggregateId, 'payload' => ['order_id' => $aggregateId, 'status' => 'created'],
        ];
    }
}
