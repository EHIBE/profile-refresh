<?php

declare(strict_types=1);

use App\Features\Profiles\Jobs\RefreshProfileJob;
use App\Features\Profiles\Models\Profile;
use App\Shared\Core\Clock;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Console;
use Tests\Support\FrozenClock;

it('claims due profiles and prints one summary line', function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    Queue::fake();
    Profile::factory()->dueNow()->count(2)->create();

    Console::pending('profiles:dispatch-due')
        ->expectsOutput('claimed 2, skipped 0, reclaimed 0')
        ->assertSuccessful()
        ->run();

    Queue::assertPushed(RefreshProfileJob::class, 2);
});

it('runs every minute on one server without overlapping', function (): void {
    $event = collect(app(Schedule::class)->events())->first(fn (Event $event): bool => str_contains($event->command ?? '', 'profiles:dispatch-due'));

    expect($event)->toBeInstanceOf(Event::class)
        ->and($event?->expression)->toBe('* * * * *')
        ->and($event?->withoutOverlapping)->toBeTrue()
        ->and($event?->onOneServer)->toBeTrue();
});

it('snapshots Horizon metrics every five minutes', function (): void {
    $event = collect(app(Schedule::class)->events())->first(fn (Event $event): bool => str_contains($event->command ?? '', 'horizon:snapshot'));

    expect($event?->expression)->toBe('*/5 * * * *');
});
