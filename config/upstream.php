<?php

declare(strict_types=1);

return [

    'driver' => env('UPSTREAM_DRIVER', 'fake'),

    'base_url' => env('UPSTREAM_BASE_URL', 'http://laravel.test/fake-upstream'),

    'allowed_hosts' => array_values(array_filter(array_map(trim(...), explode(',', (string) env('UPSTREAM_ALLOWED_HOSTS', 'laravel.test'))), fn (string $host): bool => $host !== '')),

    'connect_timeout_seconds' => 3,

    'timeout_seconds' => 10,

    'onlyfans' => [
        'enabled' => (bool) env('ONLYFANS_ENABLED', false),
        'base_url' => (string) env('ONLYFANS_BASE_URL', ''),
        'session_cookie' => (string) env('ONLYFANS_SESSION_COOKIE', ''),
        'user_agent' => (string) env('ONLYFANS_USER_AGENT', ''),
        'user_id' => (string) env('ONLYFANS_USER_ID', ''),
        'signing_rules_url' => (string) env('ONLYFANS_SIGNING_RULES_URL', ''),
        'signing_rules_sha256' => (string) env('ONLYFANS_SIGNING_RULES_SHA256', ''),
    ],

];
