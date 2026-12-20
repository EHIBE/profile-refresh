<?php

declare(strict_types=1);

use App\Features\Profiles\Models\Profile;
use App\Shared\Core\Clock;
use Tests\Support\FrozenClock;
use Tests\Support\RefreshJobs;

use function Pest\Laravel\assertDatabaseCount;

it('queues one job when dispatched twice', function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    $profile = Profile::factory()->create();

    dispatch(RefreshJobs::for($profile))->onConnection('database');
    dispatch(RefreshJobs::for($profile))->onConnection('database');

    assertDatabaseCount('jobs', 1);
});
