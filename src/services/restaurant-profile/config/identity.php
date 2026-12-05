<?php

$keyPaths = json_decode((string) env('IDENTITY_JWT_PUBLIC_KEY_PATHS', '[]'), true);

return [
    'issuer' => env('IDENTITY_JWT_ISSUER'),
    'audience' => 'restaurant-services',
    'public_key_paths' => is_array($keyPaths) ? $keyPaths : [],
    'clock_skew_seconds' => 30,
];
