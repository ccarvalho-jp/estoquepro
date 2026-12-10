<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Seed de demonstração
    |--------------------------------------------------------------------------
    |
    | Só roda em APP_ENV=local. Mantido em config para funcionar com
    | config:cache (env() direto não é confiável após o cache).
    |
    */
    'seed' => env('SEED_DEMO', false),

    'admin_email' => env('DEMO_ADMIN_EMAIL', 'admin@estoquepro.local'),
    'admin_password' => env('DEMO_ADMIN_PASSWORD', 'password'),
    'operator_email' => env('DEMO_OPERATOR_EMAIL', 'operador@estoquepro.local'),
    'operator_password' => env('DEMO_OPERATOR_PASSWORD', 'password'),
];