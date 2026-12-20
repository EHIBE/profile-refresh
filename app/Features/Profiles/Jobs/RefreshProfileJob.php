<?php

declare(strict_types=1);

namespace App\Features\Profiles\Jobs;

use App\Features\Profiles\Actions\CooldownAccountAction;
use App\Features\Profiles\Actions\Engines\BackoffEngine;
use App\Features\Profiles\Actions\FinalizeFailedRefreshAction;
use App\Features\Profiles\Actions\RefreshProfileAction;
use App\Features\Profiles\DTOs\BackoffInput;
use App\Features\Profiles\DTOs\CooldownAccountData;
use App\Features\Profiles\DTOs\FinalizeFailedRefreshData;
use App\Features\Profiles\DTOs\RefreshProfileData;
use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Profiles\Events\RefreshJobCompleted;
use App\Features\Profiles\Exceptions\RetryBudgetExhaustedException;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Support\AccountConcurrencyFunnel;
use App\Features\Profiles\Support\AccountCooldownGate;
use App\Features\Profiles\Support\RefreshLogContext;
use App\Features\Upstream\Contracts\UpstreamProfileClient;
use App\Features\Upstream\Enums\FailureCodeEnum;
use App\Shared\Authorization\ActorData;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Random\Engine\Mt19937;
use Random\Engine\Secure;
use Random\Randomizer;
use Throwable;

final class RefreshProfileJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public const int RETRY_WINDOW_SECONDS = 900;

    private const int TRANSIENT_BUDGET = 5;

    public const int ROLL_MAX = 1000000;

    private const int OVERLAP_EXPIRE_SECONDS = 30;

    private const int OVERLAP_RELEASE_SECONDS = 5;

    private const array TERMINAL_OUTCOMES = [RefreshOutcomeEnum::Malformed, RefreshOutcomeEnum::Permanent];

    private const array RETRIED_OUTCOMES = [RefreshOutcomeEnum::RateLimited, RefreshOutcomeEnum::ServerError, RefreshOutcomeEnum::Timeout];

    public int $timeout = 20;

    public int $maxExceptions = 3;

    public int $uniqueFor = 1200;

    public function __construct(
        public readonly int $profile_id,
        public readonly int $account_id,
        public readonly int $dispatched_at,
        public readonly ?int $seed = null,
        public readonly ?string $request_id = null,
    ) {
        $this->onQueue('refresh');
    }

    public function uniqueId(): string
    {
        return (string) $this->profile_id;
    }

    public function retryUntil(): DateTimeInterface
    {
        return CarbonImmutable::createFromTimestamp($this->dispatched_at + self::RETRY_WINDOW_SECONDS);
    }

    /**
     * @return list<string>
     */
    public function tags(): array
    {
        return ['account:'.$this->account_id, 'profile:'.$this->profile_id];
    }

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [
            app(RefreshLogContext::class),
            new WithoutOverlapping((string) $this->profile_id)->expireAfter(self::OVERLAP_EXPIRE_SECONDS)->releaseAfter(self::OVERLAP_RELEASE_SECONDS),
            app(AccountCooldownGate::class),
            app(AccountConcurrencyFunnel::class),
        ];
    }

    public function handle(UpstreamProfileClient $upstream, RefreshProfileAction $action, BackoffEngine $backoff, CooldownAccountAction $cooldown, RefreshLogContext $log, Dispatcher $events): void
    {
        $profile = Profile::query()->findOrFail($this->profile_id);
        $response = $upstream->fetch($profile->username);
        $result = $action->execute(ActorData::system(), new RefreshProfileData($profile->id, $response, $this->job?->uuid(), $this->attempts()));

        $log->share([
            'outcome' => $result->outcome->value,
            'http_status' => $response->status,
            'duration_ms' => $response->duration_ms,
            'revision_seen' => $result->revision_seen,
            'peak_memory_bytes' => memory_get_peak_usage(true),
        ]);
        $log->info('refresh.attempt', ['failure_code' => $result->failure_code, 'payload_bytes' => $response->body_bytes]);

        if (in_array($result->outcome, self::TERMINAL_OUTCOMES, true)) {
            $log->warning('refresh.failed', ['failure_code' => $result->failure_code]);
        }

        if (! in_array($result->outcome, self::RETRIED_OUTCOMES, true)) {
            $events->dispatch(new RefreshJobCompleted($this->profile_id, $this->account_id));

            return;
        }

        if ($result->transient_count > self::TRANSIENT_BUDGET) {
            $this->fail(RetryBudgetExhaustedException::transient());

            return;
        }

        $delay = $backoff->execute(new BackoffInput($result->outcome, $result->prior_same_outcome_count, $result->retry_after_seconds, $this->roll()))->delay_seconds;

        if ($result->outcome === RefreshOutcomeEnum::RateLimited) {
            $cooldown->execute(ActorData::system(), new CooldownAccountData($this->account_id, $delay));
            $log->warning('refresh.cooldown_set', ['cooldown_seconds' => $delay]);
        }

        $this->release($delay);
        $log->info('refresh.released', ['delay_seconds' => $delay, 'reason' => $result->outcome->value]);
    }

    public function failed(?Throwable $exception): void
    {
        app(FinalizeFailedRefreshAction::class)->execute(ActorData::system(), new FinalizeFailedRefreshData($this->profile_id));

        $log = app(RefreshLogContext::class);
        $log->begin($this);
        $log->warning('refresh.failed', ['failure_code' => FailureCodeEnum::RetryExhausted->value]);
    }

    public function roll(): int
    {
        $engine = $this->seed === null ? new Secure : new Mt19937($this->seed + $this->profile_id + $this->attempts());

        return new Randomizer($engine)->getInt(0, self::ROLL_MAX);
    }
}
