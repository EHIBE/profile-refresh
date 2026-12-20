<?php

declare(strict_types=1);

use App\Features\Profiles\Models\CustomerAccount;
use App\Features\Profiles\Models\Profile;
use App\Shared\Core\Clock;
use Database\Seeders\DatabaseSeeder;
use Tests\Support\FrozenClock;

use function Pest\Laravel\seed;

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
});

it('seeds the two agencies, madison420ivy and the demo profiles', function (): void {
    seed(DatabaseSeeder::class);

    $madison = Profile::query()->where('username', 'madison420ivy')->sole();

    expect(CustomerAccount::query()->orderBy('name')->pluck('is_heavy', 'name')->all())
        ->toBe(['Busy Agency' => true, 'Calm Agency' => false])
        ->and($madison->account->name)->toBe('Calm Agency')
        ->and($madison->display_name)->toBe('Madison Ivy')
        ->and($madison->likes)->toBe(120000)
        ->and($madison->revision)->toBe(10)
        ->and($madison->last_succeeded_at?->toIso8601String())->toBe('2026-12-20T10:00:00+00:00')
        ->and($madison->next_refresh_due_at)->toBeNull()
        ->and(Profile::query()->where('username', 'like', '%-demo-%')->whereNull('last_succeeded_at')->orderBy('username')->pluck('username')->all())
        ->toBe(['busy-demo-1', 'busy-demo-2', 'busy-demo-3', 'busy-demo-4', 'calm-demo-1', 'calm-demo-2', 'calm-demo-3', 'calm-demo-4']);
});

it('reruns without duplicating rows or resetting refreshed data', function (): void {
    seed(DatabaseSeeder::class);
    Profile::query()->where('username', 'madison420ivy')->update(['likes' => 121000, 'revision' => 11]);

    seed(DatabaseSeeder::class);

    expect(CustomerAccount::query()->count())->toBe(2)
        ->and(Profile::query()->count())->toBe(9)
        ->and(Profile::query()->where('username', 'madison420ivy')->sole()->only(['likes', 'revision']))
        ->toBe(['likes' => 121000, 'revision' => 11]);
});
