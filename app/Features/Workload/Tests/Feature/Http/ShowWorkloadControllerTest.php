<?php

declare(strict_types=1);

use App\Features\Workload\Models\WorkloadRun;
use App\Shared\Core\Clock;
use App\Shared\Http\Middleware\HandleInertiaRequests;
use Database\Factories\ProfileFactory;
use Inertia\Testing\AssertableInertia;
use Tests\Support\FrozenClock;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\get;

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
});

it('renders the workload page with counters', function (): void {
    $finished = WorkloadRun::factory()->legacy()->finished(completed_jobs: 5)->create();
    $active = WorkloadRun::factory()->create();
    ProfileFactory::new()->pending()->createOne(['account_id' => $active->busy_account_id, 'refresh_pending_since' => app(Clock::class)->now()->subSeconds(3)]);

    get(route('workload.run.show'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Workload/Show')
            ->where('runs', [
                ['id' => $active->id, 'mode' => 'fixed', 'seed' => 2026, 'busy_jobs' => 4, 'calm_profiles' => 2, 'started_at' => '2026-12-20T10:00:00Z', 'finished_at' => null, 'true_successes' => 0, 'completed_jobs' => 0],
                ['id' => $finished->id, 'mode' => 'legacy', 'seed' => 2026, 'busy_jobs' => 4, 'calm_profiles' => 2, 'started_at' => '2026-12-20T10:00:00Z', 'finished_at' => '2026-12-20T10:00:00Z', 'true_successes' => 0, 'completed_jobs' => 5],
            ])
            ->where('active', ['run_id' => $active->id, 'mode' => 'fixed', 'pending' => 1, 'true_successes' => 0, 'completed_jobs' => 0, 'oldest_pending_age_ms' => 3000])
            ->where('can_run', true)
            ->where('defaults', ['mode' => 'fixed', 'seed' => 2026, 'busy_jobs' => 40, 'calm_profiles' => 10, 'rate_limit_seconds' => 20, 'latency_min_ms' => 50, 'latency_max_ms' => 150])
            ->has('errors'));
});

it('shows no active run when every run has finished', function (): void {
    WorkloadRun::factory()->finished()->create();

    get(route('workload.run.show'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('active', null)->etc());
});

it('never writes on a poll', function (): void {
    WorkloadRun::factory()->create();
    $version = (string) app(HandleInertiaRequests::class)->version(request());

    get(route('workload.run.show'), [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => $version,
        'X-Inertia-Partial-Component' => 'Workload/Show',
        'X-Inertia-Partial-Data' => 'active',
    ])->assertOk()->assertJsonPath('props.active.pending', 0);

    assertDatabaseCount('workload_samples', 0);
});

it('rate limits page reads', function (): void {
    for ($request = 0; $request < 60; $request++) {
        get(route('workload.run.show'))->assertOk();
    }

    get(route('workload.run.show'))->assertTooManyRequests();
});
