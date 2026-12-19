<?php

declare(strict_types=1);

namespace App\Shared\Http;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

final readonly class RateLimiters
{
    public const string API = 'prf-api';

    public function __construct(private Repository $config) {}

    public function register(): void
    {
        RateLimiter::for(
            self::API,
            fn (Request $request): Limit => Limit::perMinute($this->config->integer('rate_limits.api_per_minute'))
                ->by($this->actorKey($request))
                ->response(fn (Request $request, array $headers): never => $this->refuse(self::API, $request, $headers)),
        );
    }

    /**
     * @param  array<array-key, mixed>  $headers
     */
    private function refuse(string $limiter, Request $request, array $headers): never
    {
        Log::warning('Rate limit exceeded.', [
            'limiter' => $limiter,
            'request_id' => $request->attributes->get('request_id'),
            'actor_id' => $request->user()?->getAuthIdentifier(),
            'route' => $request->route()?->getName(),
        ]);

        throw new ThrottleRequestsException(headers: $headers);
    }

    private function actorKey(Request $request): string
    {
        $user_id = $request->user()?->getAuthIdentifier();

        return is_scalar($user_id) ? 'user:'.$user_id : 'ip:'.$request->ip();
    }
}
