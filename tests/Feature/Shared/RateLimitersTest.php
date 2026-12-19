<?php

declare(strict_types=1);

use App\Shared\Http\RateLimiters;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

it('reads the api limit from config and keys guests by ip', function (): void {
    config(['rate_limits.api_per_minute' => 7]);

    $limiter = RateLimiter::limiter(RateLimiters::API);
    $limit = $limiter === null ? null : $limiter(Request::create('/api/v1/x', server: ['REMOTE_ADDR' => '203.0.113.9']));

    expect($limit)->toBeInstanceOf(Limit::class)
        ->and($limit?->maxAttempts)->toBe(7)
        ->and($limit?->key)->toBe('ip:203.0.113.9');
});
