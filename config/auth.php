<?php

return [
    // Enable only after the separately approved schema/native acceptance gate.
    'foundation_enabled' => env('AUTH_FOUNDATION_ENABLED', false),
    'notifications_enabled' => env('AUTH_NOTIFICATIONS_ENABLED', false),
    'defaults' => ['guard' => 'client', 'passwords' => 'clients'],
    'guards' => [
        'client' => ['driver' => 'session', 'provider' => 'clients'],
        'admin' => ['driver' => 'session', 'provider' => 'administrators'],
    ],
    'providers' => [
        'clients' => ['driver' => 'eloquent', 'model' => App\Models\Client::class],
        'administrators' => ['driver' => 'eloquent', 'model' => App\Models\Administrator::class],
    ],
    // Administrators have no approved public recovery channel.
    'passwords' => [
        'clients' => [
            'provider' => 'clients', 'table' => 'client_password_reset_tokens',
            'expire' => 60, 'throttle' => 60,
        ],
    ],
    'password_timeout' => 10800,
    'verification' => ['expire' => 60],
];
