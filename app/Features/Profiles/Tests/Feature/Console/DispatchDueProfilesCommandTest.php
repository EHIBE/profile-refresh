<?php

declare(strict_types=1);

use App\Features\Profiles\Jobs\RefreshProfileJob;
use App\Features\Profiles\Models\Profile;
use App\Shared\Core\Clock;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\PendingCommand;
use Tests\Support\FrozenClock;

use function Pest\Laravel\artisan;

it('claims due profiles and prints one summary line', function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    Queue::fake();
    Profile::factory()->dueNow()->count(2)->create();

    expect(artisan('profiles:dispatch-due'))->toBeInstanceOf(PendingCommand::class)
        ->expectsOutput('claimed 2, skipped 0, reclaimed 0')
        ->assertSuccessful();

    Queue::assertPushed(RefreshProfileJob::class, 2);
});

it('runs every minute on one server without overlapping', function (): void {
    $event = collect(app(Schedule::class)->events())->first(fn (object $event): bool => str_contains((string) data_get($event, 'command'), 'profiles:dispatch-due'));

    expect($event)->not->toBeNull()
        ->and(data_get($event, 'expression'))->toBe('* * * * *')
        ->and(data_get($event, 'withoutOverlapping'))->toBeTrue()
        ->and(data_get($event, 'onOneServer'))->toBeTrue();
});
