<?php

declare(strict_types=1);

return [

    'driver' => env('UPSTREAM_DRIVER', 'fake'),

    'base_url' => env('UPSTREAM_BASE_URL', 'http://laravel.test/fake-upstream'),

    'allowed_hosts' => array_values(array_filter(array_map(trim(...), explode(',', (string) env('UPSTREAM_ALLOWED_HOSTS', 'laravel.test,app.fansapi.com'))), fn (string $host): bool => $host !== '')),

    'connect_timeout_seconds' => 3,

    'timeout_seconds' => 10,

    'onlyfans' => [
        'enabled' => (bool) env('ONLYFANS_ENABLED', false),
        'base_url' => (string) env('ONLYFANS_BASE_URL', 'https://app.fansapi.com/api'),
        'api_key' => (string) env('ONLYFANS_API_KEY', ''),
    ],

];
