<?php

$configuredOrigins = array_values(array_filter(array_map(
    static fn (string $origin) => rtrim(trim($origin), '/'),
    explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))
)));

$defaultOrigins = array_values(array_filter(array_unique(array_merge(
    $configuredOrigins,
    [
        env('APP_URL') ? rtrim((string) env('APP_URL'), '/') : null,
        env('FRONTEND_URL') ? rtrim((string) env('FRONTEND_URL'), '/') : null,
    ]
))));

$isLocalEnv = in_array(env('APP_ENV', 'production'), ['local', 'development', 'testing'], true);

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => $isLocalEnv
        ? array_values(array_unique(array_merge($defaultOrigins, [
            'http://localhost',
            'http://localhost:3000',
            'http://localhost:4000',
            'http://localhost:8000',
            'http://127.0.0.1',
            'http://abc.local',
            'http://xyz.local',
            'http://pqr.local',
        ])))
        : $defaultOrigins,

    'allowed_origins_patterns' => $isLocalEnv
        ? ['#^https?://([a-z0-9-]+\.)?local(?::\d+)?$#']
        : [],

    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'X-Requested-With', 'X-CSRF-TOKEN', 'X-Portal-Hostname'],

    'exposed_headers' => [],

    'max_age' => 3600,

    'supports_credentials' => true,
];
