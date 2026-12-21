<?php

declare(strict_types=1);

use App\Features\Profiles\Contracts\RefreshMetricsQuery;
use App\Features\Profiles\DTOs\ProfileStateData;
use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Profiles\Models\CustomerAccount;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use App\Shared\Core\Clock;
use Tests\Support\FrozenClock;

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    $this->account = CustomerAccount::factory()->create();
    $this->done = Profile::factory()->for($this->account, 'account')->succeeded(500, 3)->create(['username' => 'calm-r1-1']);
    $this->waiting = Profile::factory()->for($this->account, 'account')->create(['username' => 'calm-r1-2', 'refresh_pending_since' => app(Clock::class)->now()->subSeconds(7)]);
    ProfileRefreshAttempt::factory()->for($this->done, 'profile')->outcome(RefreshOutcomeEnum::Success)->create(['peak_memory_bytes' => 2048]);
    ProfileRefreshAttempt::factory()->for($this->done, 'profile')->outcome(RefreshOutcomeEnum::RateLimited)->create(['http_status' => 429, 'peak_memory_bytes' => 4096]);
    ProfileRefreshAttempt::factory()->for($this->waiting, 'profile')->outcome(RefreshOutcomeEnum::RateLimited)->create(['http_status' => 429]);
    ProfileRefreshAttempt::factory()->outcome(RefreshOutcomeEnum::Success)->create();
});

it('returns attempt counts and per profile state', function (): void {
    $metrics = app(RefreshMetricsQuery::class)->forAccounts([$this->account->id]);

    expect($metrics->outcome_counts)->toBe(['rate_limited' => 2, 'success' => 1])
        ->and($metrics->status_counts)->toBe([200 => 1, 429 => 2])
        ->and($metrics->max_peak_memory_bytes)->toBe(4096)
        ->and($metrics->profiles)->toEqual([
            new ProfileStateData($this->done->id, $this->account->id, 'calm-r1-1', 500, 3, false),
            new ProfileStateData($this->waiting->id, $this->account->id, 'calm-r1-2', null, null, true),
        ]);
});

it('reports the pending count and the oldest claim', function (): void {
    $pending = app(RefreshMetricsQuery::class)->pending([$this->account->id]);

    expect($pending->pending_count)->toBe(1)
        ->and($pending->oldest_pending_since?->toDateTimeString())->toBe('2026-12-20 09:59:53');
});

it('returns nothing for accounts without profiles', function (): void {
    $metrics = app(RefreshMetricsQuery::class)->forAccounts([CustomerAccount::factory()->create()->id]);

    expect($metrics->outcome_counts)->toBeEmpty()
        ->and($metrics->profiles)->toBeEmpty()
        ->and($metrics->max_peak_memory_bytes)->toBe(0);
});
