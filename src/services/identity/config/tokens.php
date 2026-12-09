<?php

$publicKeyPaths = json_decode((string) env('IDENTITY_JWT_PUBLIC_KEY_PATHS', '{}'), true);

return [
    'issuer' => env('IDENTITY_JWT_ISSUER'),
    'audience' => 'restaurant-services',
    'active_kid' => env('IDENTITY_JWT_ACTIVE_KID'),
    'private_key_path' => env('IDENTITY_JWT_PRIVATE_KEY_PATH'),
    'public_key_paths' => is_array($publicKeyPaths) ? $publicKeyPaths : [],
    'access_ttl_seconds' => (int) env('IDENTITY_ACCESS_TOKEN_TTL_SECONDS', 300),
    'refresh_family_ttl_seconds' => (int) env('IDENTITY_REFRESH_FAMILY_TTL_SECONDS', 2592000),
];
