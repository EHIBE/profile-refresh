<?php

declare(strict_types=1);

return [

    'api_per_minute' => (int) env('RATE_LIMIT_API_PER_MINUTE', 60),

    'pages_per_minute' => (int) env('RATE_LIMIT_PAGES_PER_MINUTE', 60),

    'workload_per_minute' => (int) env('RATE_LIMIT_WORKLOAD_PER_MINUTE', 5),

];
