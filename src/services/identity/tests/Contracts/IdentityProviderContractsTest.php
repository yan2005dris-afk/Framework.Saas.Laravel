<?php

namespace Tests\Contracts;

use GuzzleHttp\Psr7\Uri;
use PhpPact\Standalone\ProviderVerifier\Model\Config\PublishOptions;
use PhpPact\Standalone\ProviderVerifier\Model\Source\Broker;
use PhpPact\Standalone\ProviderVerifier\Model\VerifierConfig;
use PhpPact\Standalone\ProviderVerifier\Verifier;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

final class IdentityProviderContractsTest extends TestCase
{
    private ?Process $server = null;
    private string $databasePath;
    private string $keyDirectory;
    private int $port;

    protected function setUp(): void
    {
        $serviceDir = dirname(__DIR__, 2);
        $this->databasePath = tempnam(sys_get_temp_dir(), 'identity-pact-');
        $this->keyDirectory = sys_get_temp_dir().'/identity-pact-keys-'.bin2hex(random_bytes(6));
        mkdir($this->keyDirectory, 0700, true);
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        self::assertNotFalse($key);
        self::assertTrue(openssl_pkey_export($key, $privatePem));
        $publicPem = openssl_pkey_get_details($key)['key'];
        file_put_contents($this->keyDirectory.'/private.pem', $privatePem, LOCK_EX);
        file_put_contents($this->keyDirectory.'/public.pem', $publicPem, LOCK_EX);
        $env = [
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
            'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $this->databasePath, 'CACHE_STORE' => 'array',
            'IDENTITY_JWT_ISSUER' => 'https://identity.test', 'IDENTITY_JWT_ACTIVE_KID' => 'pact-test-key',
            'IDENTITY_JWT_PRIVATE_KEY_PATH' => $this->keyDirectory.'/private.pem',
            'IDENTITY_JWT_PUBLIC_KEY_PATHS' => json_encode(['pact-test-key' => $this->keyDirectory.'/public.pem']),
            'IDENTITY_ACCESS_TOKEN_TTL_SECONDS' => '300', 'IDENTITY_REFRESH_FAMILY_TTL_SECONDS' => '2592000',
        ];
        $migrate = new Process([PHP_BINARY, 'artisan', 'migrate:fresh', '--force'], $serviceDir, $env);
        $migrate->run();
        self::assertTrue($migrate->isSuccessful(), $migrate->getOutput().$migrate->getErrorOutput());

        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
        self::assertIsResource($socket, "Could not reserve provider port: {$error}");
        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        $this->port = (int) substr(strrchr($address, ':'), 1);
        $this->server = new Process([PHP_BINARY, '-S', "127.0.0.1:{$this->port}", 'tests/Contracts/provider-router.php'], $serviceDir, $env);
        $this->server->start();

        $deadline = microtime(true) + 10;
        do {
            usleep(100_000);
            $response = @file_get_contents("http://127.0.0.1:{$this->port}/api/v1/health");
        } while ($response === false && microtime(true) < $deadline && $this->server->isRunning());
        self::assertIsString($response, $this->server->getOutput().$this->server->getErrorOutput());
    }

    protected function tearDown(): void
    {
        $this->server?->stop();
        @unlink($this->databasePath);
        @unlink($this->keyDirectory.'/private.pem');
        @unlink($this->keyDirectory.'/public.pem');
        @rmdir($this->keyDirectory);
        parent::tearDown();
    }

    public function test_restaurant_web_http_pact_against_identity_provider(): void
    {
        $config = new VerifierConfig();
        $config->getProviderInfo()->setName('identity-http')->setHost('127.0.0.1')->setPort($this->port);
        $config->getProviderState()
            ->setStateChangeUrl(new Uri("http://127.0.0.1:{$this->port}/pact-provider-state"))
            ->setStateChangeAsBody(true);
        $verifier = new Verifier($config);
        if ($brokerUrl = getenv('PACT_BROKER_BASE_URL')) {
            $broker = (new Broker())->setUrl(new Uri($brokerUrl));
            if ($username = getenv('PACT_BROKER_USERNAME')) {
                $broker->setUsername($username)->setPassword(getenv('PACT_BROKER_PASSWORD') ?: '');
            }
            $config->setPublishOptions((new PublishOptions())
                ->setProviderVersion(getenv('PACT_PROVIDER_VERSION') ?: (getenv('GITHUB_SHA') ?: 'local'))
                ->setProviderBranch(getenv('PACT_PROVIDER_BRANCH') ?: (getenv('GITHUB_REF_NAME') ?: 'local')));
            $verifier = (new Verifier($config))->addBroker($broker);
        } else {
            $pactDir = getenv('PACT_DIR') ?: dirname(__DIR__, 5).'/contracts/pacts';
            $verifier->addFile($pactDir.'/restaurant-web-identity-http.json');
        }

        self::assertTrue($verifier->verify(), $this->server->getOutput().$this->server->getErrorOutput());
    }
}
