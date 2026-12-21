<?php

return [
    // Minutos de validez de los JWT de la API de pedidos.
    'token_ttl_minutes' => (int) env('JWT_TTL_MINUTES', 60),
];
