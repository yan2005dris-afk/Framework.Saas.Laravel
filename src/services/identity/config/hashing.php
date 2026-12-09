<?php

return [
    'driver' => 'argon2id',
    'bcrypt' => ['rounds' => 12, 'verify' => true],
    'argon' => [
        'memory' => (int) env('IDENTITY_ARGON_MEMORY_KIB', 19456),
        'threads' => (int) env('IDENTITY_ARGON_THREADS', 1),
        'time' => (int) env('IDENTITY_ARGON_TIME', 2),
        'verify' => true,
    ],
    'rehash_on_login' => true,
    // Public dummy verifier only; no principal can authenticate with this hash.
    'dummy_credential_hash' => env('IDENTITY_DUMMY_CREDENTIAL_HASH') ?: '$argon2id$v=19$m=19456,t=2,p=1$WGRjNW5oNlNuR0RESS8yYw$jfhuc42bZ2gb9oGMFsz87dUVj5L2Nhezq/56BZw/Vyg',
];
