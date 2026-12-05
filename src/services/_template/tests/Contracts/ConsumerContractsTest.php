<?php

namespace Tests\Contracts;

use PhpPact\Consumer\InteractionBuilder;
use PhpPact\Consumer\MessageBuilder;
use PhpPact\Consumer\Model\ConsumerRequest;
use PhpPact\Consumer\Model\ProviderResponse;
use PhpPact\Standalone\MockService\MockServerConfig;
use PhpPact\Standalone\PactMessage\PactMessageConfig;
use PHPUnit\Framework\TestCase;

class ConsumerContractsTest extends TestCase
{
    private function pactDirectory(): string
    {
        $directory = getenv('PACT_DIR') ?: dirname(__DIR__, 5).'/contracts/pacts';
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        return $directory;
    }

    public function test_http_consumer_contract_against_pact_mock(): void
    {
        $config = (new MockServerConfig())
            ->setConsumer('restaurant-web')
            ->setProvider('service-template-http')
            ->setPactDir($this->pactDirectory());
        $request = (new ConsumerRequest())
            ->setMethod('GET')
            ->setPath('/api/v1/health')
            ->addHeader('Accept', 'application/json');
        $response = (new ProviderResponse())
            ->setStatus(200)
            ->addHeader('Content-Type', 'application/json')
            ->setBody(['status' => 'up', 'service' => 'service-template', 'version' => '0.1.0']);
        $builder = new InteractionBuilder($config);
        $builder->uponReceiving('a versioned service health request')->with($request)->willRespondWith($response);

        $body = file_get_contents($config->getBaseUri().'/api/v1/health', false, stream_context_create([
            'http' => ['header' => "Accept: application/json\r\n"],
        ]));
        $this->assertIsString($body);
        $this->assertSame('up', json_decode($body, true, 512, JSON_THROW_ON_ERROR)['status']);
        $this->assertTrue($builder->verify());
    }

    public function test_async_consumer_contract_accepts_a_versioned_event(): void
    {
        $config = (new PactMessageConfig())
            ->setConsumer('pact-example-consumer')
            ->setProvider('service-template-events')
            ->setPactDir($this->pactDirectory());
        $event = [
            'event_id' => 'probe-1', 'type' => 'platform.probe.v1', 'schema_version' => 1,
            'tenant_id' => 'tenant-test', 'aggregate_id' => 'probe-1',
            'occurred_at' => '2026-12-04T00:00:00Z', 'correlation_id' => 'correlation-1',
            'causation_id' => 'command-1', 'payload' => ['probe_id' => 'probe-1'],
        ];
        $received = null;
        $content = (object) ['event' => $event];
        $builder = new MessageBuilder($config);
        $builder->expectsToReceive('a versioned platform probe event')
            ->withMetadata(['topic' => 'platform.probe.v1', 'contentType' => 'application/json'])
            ->withContent($content);
        $builder->setCallback(static function (string $message) use (&$received): void {
            $received = json_decode($message, true, 512, JSON_THROW_ON_ERROR)['contents']['event'];
        });

        $this->assertTrue($builder->verify());
        ksort($event);
        ksort($received);
        $this->assertSame($event, $received);
    }
}
