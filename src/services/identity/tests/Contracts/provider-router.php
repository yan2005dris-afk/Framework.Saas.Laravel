<?php

use App\Models\IdentitySession;
use App\Models\Principal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) === '/pact-provider-state') {
    $state = json_decode(file_get_contents('php://input'), true)['state'] ?? '';
    $actors = [
        'a customer with valid credentials exists' => ['customer', 'buyer@example.test', 'customer-passphrase-123', ['customer']],
        'a staff member with the cashier scope exists' => ['staff', 'cashier@example.test', 'staff-passphrase-123', ['cashier']],
    ];

    if (isset($actors[$state])) {
        [$actor, $email, $password, $scopes] = $actors[$state];
        $tenant = '11000000-0000-4000-8000-000000000001';
        $principal = Principal::query()->updateOrCreate(
            ['tenant_id' => $tenant, 'actor_type' => $actor, 'email' => $email],
            ['name' => $actor === 'staff' ? 'Cashier' : 'Ana Buyer', 'credential_hash' => Hash::make($password)],
        );
        $principal->scopes()->delete();
        $principal->assignScopes($scopes);
    } elseif ($state === 'an active customer refresh token exists') {
        $principal = Principal::query()->firstOrCreate(
            ['tenant_id' => '11000000-0000-4000-8000-000000000001', 'actor_type' => 'customer', 'email' => 'refresh@example.test'],
            ['name' => 'Refresh Buyer', 'credential_hash' => Hash::make('customer-passphrase-123')],
        );
        $principal->assignScopes(['customer']);
        $rawToken = str_repeat('R', 43);
        $sessionIds = DB::table('identity_refresh_tokens')->where('token_hash', hash('sha256', $rawToken))->pluck('session_id');
        DB::table('identity_refresh_tokens')->whereIn('session_id', $sessionIds)->delete();
        IdentitySession::query()->whereIn('id', $sessionIds)->delete();
        $session = IdentitySession::query()->create([
            'principal_id' => $principal->id, 'tenant_id' => $principal->tenant_id,
            'expires_at' => now()->addSeconds((int) config('tokens.refresh_family_ttl_seconds')),
        ]);
        $session->refreshTokens()->create([
            'token_hash' => hash('sha256', $rawToken), 'expires_at' => $session->expires_at,
        ]);
    } elseif ($state !== '') {
        http_response_code(500);
        exit('Unknown Pact provider state');
    }

    http_response_code(200);
    exit('Provider state configured');
}

$app->handleRequest(Request::capture());
