<?php

return [
    'default' => env('BROADCAST_DRIVER', 'null'),
    'connections'=> [
        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
        ],
        'pusher' => [
            'driver' => 'pusher',
            'key' => env('PUSHER_APP_KEY'),
            'secret' => env('PUSHER_APP_SECRET'),
            'app_id' => env('PUSHER_APP_ID'),
            'options' => [
                'cluster' => env('PUSHER_APP_CLUSTER'),
                'useTLS' => env('PUSHER_SCHEME', 'https') === 'https',
                'host' => env('PUSHER_HOST'),
                'port' => env('PUSHER_PORT', 443),
                'scheme' => env('PUSHER_SCHEME', 'https'),
                'encrypted' => env('PUSHER_SCHEME', 'https') === 'https',
                'client_host' => env('PUSHER_CLIENT_HOST', env('PUSHER_HOST')),
                'client_port' => env('PUSHER_CLIENT_PORT', env('PUSHER_PORT', 443)),
            ],
        ],
    ]
];
