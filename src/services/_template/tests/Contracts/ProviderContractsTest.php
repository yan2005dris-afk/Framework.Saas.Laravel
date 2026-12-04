<?php

namespace Tests\Contracts;

use GuzzleHttp\Psr7\Uri;
use PhpPact\Standalone\ProviderVerifier\Model\Config\ProviderTransport;
use PhpPact\Standalone\ProviderVerifier\Model\Config\PublishOptions;
use PhpPact\Standalone\ProviderVerifier\Model\Source\Broker;
use PhpPact\Standalone\ProviderVerifier\Model\VerifierConfig;
use PhpPact\Standalone\ProviderVerifier\Verifier;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

final class ProviderContractsTest extends TestCase
{
    private ?Process $server = null;
    private int $port;

    protected function setUp(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
        self::assertIsResource($socket, "Could not reserve provider port: {$error}");
        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        $this->port = (int) substr(strrchr($address, ':'), 1);

        $root = dirname(__DIR__, 2);
        $this->server = new Process([
            PHP_BINARY, '-S', "127.0.0.1:{$this->port}", $root.'/tests/Contracts/provider-router.php',
        ], $root, [
            'APP_ENV' => 'testing',
            'APP_DEBUG' => 'true',
            'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
            'SERVICE_NAME' => 'service-template',
            'SERVICE_VERSION' => '0.1.0',
        ]);
        $this->server->start();
        $deadline = microtime(true) + 10;
        $statusCode = 0;
        $response = false;
        $context = stream_context_create(['http' => [
            'header' => "Accept: application/json\r\n",
            'ignore_errors' => true,
        ]]);
        do {
            usleep(100_000);
            $response = @file_get_contents("http://127.0.0.1:{$this->port}/api/v1/health", false, $context);
            $statusLine = $http_response_header[0] ?? '';
            $statusCode = preg_match('/\s(\d{3})\s/', $statusLine, $matches) ? (int) $matches[1] : 0;
        } while ($statusCode !== 200 && microtime(true) < $deadline && $this->server->isRunning());
        self::assertSame(
            200,
            $statusCode,
            'Laravel provider did not become ready. Response: '.(is_string($response) ? $response : '(empty)')
                .' Process output: '.$this->server->getOutput().$this->server->getErrorOutput(),
        );
    }

    protected function tearDown(): void
    {
        $this->server?->stop();
        parent::tearDown();
    }

    public function test_http_pact_against_the_running_laravel_provider(): void
    {
        $verifier = $this->verifier('service-template-http');
        $this->addPactSource($verifier, 'restaurant-web-service-template-http.json');
        self::assertTrue($verifier->verify());
    }

    public function test_async_pact_against_the_provider_message_protocol(): void
    {
        $config = $this->config('service-template-events');
        $config->addProviderTransport((new ProviderTransport())
            ->setProtocol(ProviderTransport::MESSAGE_PROTOCOL)
            ->setPort($this->port)->setPath('/pact-messages')->setScheme('http'));
        $verifier = $this->verifierWithConfig($config);
        $this->addPactSource($verifier, 'pact-example-consumer-service-template-events.json');
        self::assertTrue($verifier->verify());
    }

    private function config(string $provider): VerifierConfig
    {
        $config = new VerifierConfig();
        $config->getProviderInfo()->setName($provider)->setHost('127.0.0.1')->setPort($this->port);
        $config->getProviderState()
            ->setStateChangeUrl(new Uri("http://127.0.0.1:{$this->port}/pact-change-state"))
            ->setStateChangeAsBody(true);
        if ($level = getenv('PACT_LOGLEVEL')) {
            $config->setLogLevel($level);
        }
        return $config;
    }

    private function verifier(string $provider): Verifier
    {
        return $this->verifierWithConfig($this->config($provider));
    }

    private function verifierWithConfig(VerifierConfig $config): Verifier
    {
        if ($brokerUrl = getenv('PACT_BROKER_BASE_URL')) {
            $broker = (new Broker())->setUrl(new Uri($brokerUrl));
            if ($username = getenv('PACT_BROKER_USERNAME')) {
                $broker->setUsername($username)->setPassword(getenv('PACT_BROKER_PASSWORD') ?: '');
            }
            $config->setPublishOptions((new PublishOptions())
                ->setProviderVersion(getenv('PACT_PROVIDER_VERSION') ?: (getenv('GITHUB_SHA') ?: 'local'))
                ->setProviderBranch(getenv('PACT_PROVIDER_BRANCH') ?: (getenv('GITHUB_REF_NAME') ?: 'local')));
            return (new Verifier($config))->addBroker($broker);
        }
        return new Verifier($config);
    }

    private function addPactSource(Verifier $verifier, string $filename): void
    {
        if (! getenv('PACT_BROKER_BASE_URL')) {
            $pactDirectory = getenv('PACT_DIR') ?: dirname(__DIR__, 4).'/contracts/pacts';
            $verifier->addFile($pactDirectory.'/'.$filename);
        }
    }
}
