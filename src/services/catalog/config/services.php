<?php

return [
    'profile' => [
        'url' => env('PROFILE_SERVICE_URL'),
        'connect_timeout' => (int) env('PROFILE_SERVICE_CONNECT_TIMEOUT', 2),
        'timeout' => (int) env('PROFILE_SERVICE_TIMEOUT', 5),
    ],
];
