<?php

declare(strict_types=1);

namespace App\Features\Profiles\Support;

use App\Features\Profiles\Actions\Engines\BackoffEngine;
use App\Features\Profiles\Actions\RecordCooldownSkipAction;
use App\Features\Profiles\DTOs\BackoffInput;
use App\Features\Profiles\DTOs\RecordCooldownSkipData;
use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Profiles\Jobs\RefreshProfileJob;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Clock;
use Closure;
use Illuminate\Contracts\Cache\Repository;

final readonly class AccountCooldownGate
{
    public function __construct(
        private Repository $cache,
        private Clock $clock,
        private RecordCooldownSkipAction $skips,
        private BackoffEngine $backoff,
    ) {}

    public function handle(RefreshProfileJob $job, Closure $next): mixed
    {
        $until = filter_var($this->cache->get(AccountCacheKeys::cooldown($job->account_id)), FILTER_VALIDATE_INT);
        $remaining = $until === false ? 0 : $until - $this->clock->now()->getTimestamp();

        if ($remaining <= 0) {
            return $next($job);
        }

        $this->skips->execute(ActorData::system(), new RecordCooldownSkipData($job->profile_id, $job->job?->uuid(), $job->attempts()));
        $job->release($this->backoff->execute(new BackoffInput(RefreshOutcomeEnum::CooldownSkipped, 0, $remaining, $job->roll()))->delay_seconds);

        return null;
    }
}
