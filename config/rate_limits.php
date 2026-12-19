<?php

declare(strict_types=1);

return [

    'api_per_minute' => (int) env('RATE_LIMIT_API_PER_MINUTE', 60),

];
