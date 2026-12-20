<?php

declare(strict_types=1);

namespace App\Features\Profiles\Support;

use App\Features\Profiles\Jobs\RefreshProfileJob;
use Closure;
use Illuminate\Support\Facades\Cache;

final readonly class AccountConcurrencyFunnel
{
    private const int LIMIT = 2;

    private const int RELEASE_AFTER_SECONDS = 30;

    private const int MIN_RELEASE_SECONDS = 1;

    private const int RELEASE_SPAN_SECONDS = 4;

    public function handle(RefreshProfileJob $job, Closure $next): mixed
    {
        return Cache::funnel(AccountCacheKeys::funnel($job->account_id))
            ->limit(self::LIMIT)
            ->releaseAfter(self::RELEASE_AFTER_SECONDS)
            ->block(0)
            ->then(
                fn (): mixed => $next($job),
                function () use ($job): void {
                    $job->release(self::MIN_RELEASE_SECONDS + intdiv(self::RELEASE_SPAN_SECONDS * $job->roll(), RefreshProfileJob::ROLL_MAX));
                },
            );
    }
}
