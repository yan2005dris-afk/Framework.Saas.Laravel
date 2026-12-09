<?php

namespace App\Services;

use RuntimeException;

class JwtSigningKeyProvider
{
    /** @return array{kid: string, private_key: string} */
    public function activeSigningKey(): array
    {
        $kid = config('tokens.active_kid');
        $privatePath = config('tokens.private_key_path');
        $publicPaths = config('tokens.public_key_paths', []);

        if (! is_string($kid) || trim($kid) === '' || ! is_string($privatePath) || $privatePath === '') {
            throw new RuntimeException('Identity JWT signing key configuration is incomplete.');
        }

        $privatePem = @file_get_contents($privatePath);
        $publicPath = is_array($publicPaths) ? ($publicPaths[$kid] ?? null) : null;
        $publicPem = is_string($publicPath) && $publicPath !== '' ? @file_get_contents($publicPath) : false;
        if (! is_string($privatePem) || ! is_string($publicPem)) {
            throw new RuntimeException('Identity JWT active key material is unavailable.');
        }

        $this->publicKeys();

        $privateKey = openssl_pkey_get_private($privatePem);
        $publicKey = openssl_pkey_get_public($publicPem);
        $privateDetails = $privateKey === false ? false : openssl_pkey_get_details($privateKey);
        $publicDetails = $publicKey === false ? false : openssl_pkey_get_details($publicKey);

        if (! is_array($privateDetails) || ! is_array($publicDetails)
            || ($privateDetails['type'] ?? null) !== OPENSSL_KEYTYPE_RSA
            || ($publicDetails['type'] ?? null) !== OPENSSL_KEYTYPE_RSA
            || ($privateDetails['bits'] ?? 0) < 2048
            || ($publicDetails['bits'] ?? 0) < 2048
            || ! hash_equals($privateDetails['rsa']['n'] ?? '', $publicDetails['rsa']['n'] ?? '')
            || ! hash_equals($privateDetails['rsa']['e'] ?? '', $publicDetails['rsa']['e'] ?? '')) {
            throw new RuntimeException('Identity JWT key must be a matching RSA key pair of at least 2048 bits.');
        }

        return ['kid' => $kid, 'private_key' => $privatePem];
    }

    /** @return array<string, string> Public PEMs keyed by kid for downstream verifiers. */
    public function publicKeys(): array
    {
        $paths = config('tokens.public_key_paths', []);
        if (! is_array($paths) || $paths === []) {
            throw new RuntimeException('Identity JWT public verification key ring is not configured.');
        }

        $keys = [];
        foreach ($paths as $kid => $path) {
            if (! is_string($kid) || trim($kid) === '' || ! is_string($path) || $path === '') {
                throw new RuntimeException('Identity JWT public key ring is invalid.');
            }

            $pem = @file_get_contents($path);
            $key = is_string($pem) ? openssl_pkey_get_public($pem) : false;
            $details = $key === false ? false : openssl_pkey_get_details($key);
            if (! is_array($details) || ($details['type'] ?? null) !== OPENSSL_KEYTYPE_RSA || ($details['bits'] ?? 0) < 2048) {
                throw new RuntimeException('Identity JWT public key ring contains invalid key material.');
            }

            $keys[$kid] = $pem;
        }

        return $keys;
    }
}
