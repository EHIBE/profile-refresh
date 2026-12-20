<?php

declare(strict_types=1);

use App\Features\Profiles\Models\Profile;
use App\Shared\Core\Clock;
use Illuminate\Support\Facades\DB;
use Tests\Support\FrozenClock;
use Tests\Support\RefreshJobs;

it('sets retryUntil from the claim time', function (): void {
    $clock = FrozenClock::at('2026-12-20 10:00:00');
    app()->instance(Clock::class, $clock);
    $job = RefreshJobs::for(Profile::factory()->create());
    $clock->advanceSeconds(120);

    dispatch($job)->onConnection('database');

    $payload = DB::table('jobs')->value('payload');

    expect($payload)->toBeString();

    $payload = is_string($payload) ? json_decode($payload, true, 32, JSON_THROW_ON_ERROR) : [];

    expect($payload)->toHaveKey('retryUntil', $clock->now()->subSeconds(120)->getTimestamp() + 900)
        ->and(DB::table('jobs')->value('queue'))->toBe('refresh');
});
