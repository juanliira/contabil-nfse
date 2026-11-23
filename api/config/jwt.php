<?php

return [
    // `env()` devolve '' para variável vazia; `?:` garante o fallback.
    'secret' => env('JWT_SECRET') ?: env('APP_KEY'),
    'algorithm' => 'HS256',
    'default_expiration_hours' => (int) env('JWT_DEFAULT_EXPIRATION_HOURS', 72),
];
