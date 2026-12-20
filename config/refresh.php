<?php

declare(strict_types=1);

return [

    'handler' => env('REFRESH_HANDLER', 'fixed'),

    'account_allowlist' => array_values(array_filter(array_map(trim(...), explode(',', (string) env('REFRESH_ACCOUNT_ALLOWLIST', ''))), fn (string $id): bool => $id !== '')),

    'heavy_queue_enabled' => (bool) env('REFRESH_HEAVY_QUEUE_ENABLED', false),

    'body_max_bytes' => 65536,

];
