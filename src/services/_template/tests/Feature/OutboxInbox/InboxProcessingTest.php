<?php

namespace Tests\Feature\OutboxInbox;

use App\Messaging\Inbox\InboxProcessor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class InboxProcessingTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('test_handler_effects');
        Schema::create('test_handler_effects', function (Blueprint $table): void {
            $table->id();
            $table->string('event_id');
        });
    }

    public function test_inbox_deduplicates_redelivery_by_consumer_and_event_id(): void
    {
        $processor = app(InboxProcessor::class);
        $event = $this->event('order-5');
        $handlerCalls = 0;
        $handler = function (array $received) use (&$handlerCalls): void {
            $handlerCalls++;
            DB::table('test_handler_effects')->insert(['event_id' => $received['event_id']]);
        };

        $this->assertTrue($processor->process('kitchen', $event, $handler));
        $this->assertFalse($processor->process('kitchen', array_reverse($event), $handler));

        $this->assertSame(1, $handlerCalls);
        $this->assertDatabaseCount('test_handler_effects', 1);
        $this->assertDatabaseCount('inbox_messages', 1);
    }

    public function test_handler_failure_rolls_back_inbox_and_effects_before_redelivery(): void
    {
        $processor = app(InboxProcessor::class);
        $event = $this->event('order-6');

        try {
            $processor->process('accounting', $event, function (array $received): void {
                DB::table('test_handler_effects')->insert(['event_id' => $received['event_id']]);
                throw new RuntimeException('Handler failed before commit.');
            });
            $this->fail('The handler exception should be propagated.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Handler failed before commit.', $exception->getMessage());
        }

        $this->assertDatabaseCount('test_handler_effects', 0);
        $this->assertDatabaseCount('inbox_messages', 0);

        $this->assertTrue($processor->process('accounting', $event, function (array $received): void {
            DB::table('test_handler_effects')->insert(['event_id' => $received['event_id']]);
        }));
        $this->assertDatabaseCount('test_handler_effects', 1);
        $this->assertDatabaseCount('inbox_messages', 1);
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
