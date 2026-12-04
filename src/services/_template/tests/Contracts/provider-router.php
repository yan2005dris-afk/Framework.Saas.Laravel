<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$appRoot = dirname(__DIR__, 2);
require $appRoot.'/vendor/autoload.php';
$app = require $appRoot.'/bootstrap/app.php';

if (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) === '/pact-messages') {
    $request = json_decode(file_get_contents('php://input'), true) ?: [];
    $message = [
        'event' => [
            'event_id' => 'probe-1', 'type' => 'platform.probe.v1', 'schema_version' => 1,
            'tenant_id' => 'tenant-test', 'aggregate_id' => 'probe-1',
            'occurred_at' => '2026-12-04T00:00:00Z', 'correlation_id' => 'correlation-1',
            'causation_id' => 'command-1', 'payload' => ['probe_id' => 'probe-1'],
        ],
    ];
    header('Content-Type: application/json');
    header('Pact-Message-Metadata: '.base64_encode(json_encode([
        'topic' => 'platform.probe.v1', 'contentType' => 'application/json',
    ], JSON_THROW_ON_ERROR)));
    echo json_encode($message, JSON_THROW_ON_ERROR);
    return;
}

if (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) === '/pact-change-state') {
    http_response_code(200);
    header('Content-Type: text/plain');
    echo 'provider state configured';
    return;
}

$app->handleRequest(Request::capture());
