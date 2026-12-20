<?php

declare(strict_types=1);

use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Workload\Actions\Engines\FakeProfileEngine;
use App\Features\Workload\DTOs\FakeProfileInput;
use App\Features\Workload\Enums\PayloadFormatEnum;
use App\Features\Workload\Models\WorkloadRun;
use App\Features\Workload\Models\WorkloadSample;
use App\Shared\Core\Clock;
use Database\Factories\CustomerAccountFactory;
use Database\Factories\ProfileFactory;
use Database\Factories\ProfileRefreshAttemptFactory;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\Console;
use Tests\Support\FrozenClock;

const REPORT_KEYS = ['run_id', 'mode', 'seed', 'busy_jobs', 'calm_profiles', 'rate_limit_seconds', 'latency_min_ms', 'latency_max_ms', 'workers', 'm1_true_successes', 'm2_upstream_calls_per_success', 'm3_oldest_waiting_ms', 'm4_completed_minus_successes', 'm5_wrong_likes_profiles', 'm5_profiles'];

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));

    $truth = fn (string $username): int => new FakeProfileEngine()->execute(new FakeProfileInput($username, 2026, 1, PayloadFormatEnum::New, 0, 0))->likes;
    $busy = CustomerAccountFactory::new()->createOne();
    $calm = CustomerAccountFactory::new()->createOne();
    $this->legacy = WorkloadRun::factory()->legacy()->finished(completed_jobs: 5, upstream_calls: 9)->create(['busy_account_id' => $busy->id, 'calm_account_id' => $calm->id]);
    $right = ProfileFactory::new()->for($calm, 'account')->succeeded($truth('calm-r1-1'), 1)->createOne(['username' => 'calm-r1-1']);
    ProfileFactory::new()->for($busy, 'account')->succeeded(0, 1)->createOne(['username' => 'busy-r1-1']);
    ProfileRefreshAttemptFactory::new()->for($right, 'profile')->outcome(RefreshOutcomeEnum::Success)->createOne();
    ProfileRefreshAttemptFactory::new()->for($right, 'profile')->outcome(RefreshOutcomeEnum::Success)->createOne();
    ProfileRefreshAttemptFactory::new()->for($right, 'profile')->outcome(RefreshOutcomeEnum::Success)->createOne();
    WorkloadSample::factory()->for($this->legacy, 'run')->create(['oldest_pending_age_ms' => 4000]);
    WorkloadSample::factory()->for($this->legacy, 'run')->create(['oldest_pending_age_ms' => 12000]);

    $this->fixed = WorkloadRun::factory()->finished(completed_jobs: 0, upstream_calls: 0)->create([
        'busy_account_id' => CustomerAccountFactory::new()->createOne()->id,
        'calm_account_id' => CustomerAccountFactory::new()->createOne()->id,
    ]);
});

it('prints M-1 to M-5 for both modes', function (): void {
    Console::pending('workload:report', ['--last' => '2'])
        ->expectsOutputToContain("Run {$this->fixed->id}  mode fixed  seed 2026")
        ->expectsOutputToContain("Run {$this->legacy->id}  mode legacy  seed 2026")
        ->expectsOutputToContain('M-1 true successes .............. 3')
        ->expectsOutputToContain('M-2 upstream calls per success .. 3.00')
        ->expectsOutputToContain('M-2 upstream calls per success .. undefined')
        ->expectsOutputToContain('M-3 oldest waiting age ms ........ 12000')
        ->expectsOutputToContain('M-4 completed minus true success . 2')
        ->expectsOutputToContain('M-5 wrong likes profiles ......... 1 of 2')
        ->assertSuccessful()
        ->run();
});

it('prints the same data as JSON with exact keys', function (): void {
    expect(Artisan::call('workload:report', ['--run' => (string) $this->legacy->id, '--json' => true]))->toBe(0);

    $reports = json_decode(Artisan::output(), true, 8, JSON_THROW_ON_ERROR);

    expect($reports)->toBeArray()->toHaveCount(1)
        ->and(array_keys((array) data_get($reports, '0')))->toBe(REPORT_KEYS)
        ->and(data_get($reports, '0.m2_upstream_calls_per_success'))->toBe('3.00')
        ->and(data_get($reports, '0.m5_wrong_likes_profiles'))->toBe(1);
});

it('fails for an unknown run', function (): void {
    Console::pending('workload:report', ['--run' => '999999'])->assertFailed()->run();
});
