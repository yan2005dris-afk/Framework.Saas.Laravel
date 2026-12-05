<?php

namespace App\Providers;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ServiceProvider;
use LogicException;

class IdentityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! in_array('argon2id', password_algos(), true) || config('hashing.driver') !== 'argon2id') {
            throw new LogicException('Identity requires a PHP runtime with Argon2id enabled.');
        }

        $cost = config('hashing.argon');
        if (! is_array($cost)
            || ($cost['memory'] ?? 0) < 19456 || ($cost['memory'] ?? 0) > 131072
            || ($cost['time'] ?? 0) < 2 || ($cost['time'] ?? 0) > 6
            || ($cost['threads'] ?? 0) < 1 || ($cost['threads'] ?? 0) > 4) {
            throw new LogicException('Identity Argon2id cost settings are outside the supported safe range.');
        }

        $dummyHash = (string) config('hashing.dummy_credential_hash');
        if ((password_get_info($dummyHash)['algoName'] ?? null) !== 'argon2id'
            || Hash::needsRehash($dummyHash)) {
            throw new LogicException('Identity dummy credential hash must match the configured Argon2id costs.');
        }

        $this->app->instance('identity.dummy_credential_hash', $dummyHash);
    }
}
