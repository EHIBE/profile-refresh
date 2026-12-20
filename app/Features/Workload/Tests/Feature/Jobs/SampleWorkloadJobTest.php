<?php

declare(strict_types=1);

use App\Features\Workload\Jobs\SampleWorkloadJob;
use App\Features\Workload\Models\WorkloadRun;
use App\Shared\Core\Clock;
use Database\Factories\ProfileFactory;
use Illuminate\Support\Facades\Queue;
use Tests\Support\FrozenClock;

use function Pest\Laravel\assertDatabaseHas;

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    Queue::fake();
    $this->run = WorkloadRun::factory()->create();
});

it('samples again in one second while profiles are pending', function (): void {
    ProfileFactory::new()->pending()->createOne(['account_id' => $this->run->busy_account_id]);

    app()->call(new SampleWorkloadJob($this->run->id)->handle(...));

    Queue::assertPushedOn('alerts', SampleWorkloadJob::class, fn (SampleWorkloadJob $job): bool => $job->run_id === $this->run->id && $job->delay === 1);
    assertDatabaseHas('workload_samples', ['workload_run_id' => $this->run->id, 'pending_count' => 1]);
});

it('stops once the run has finished', function (): void {
    app()->call(new SampleWorkloadJob($this->run->id)->handle(...));

    Queue::assertNothingPushed();
    expect($this->run->refresh()->finished_at?->toDateTimeString())->toBe('2026-12-20 10:00:00');
});
