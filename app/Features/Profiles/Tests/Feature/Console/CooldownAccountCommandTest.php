<?php

declare(strict_types=1);

use App\Shared\Core\Clock;
use Illuminate\Support\Facades\Cache;
use Tests\Support\Console;
use Tests\Support\FrozenClock;

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
});

it('cools an account by hand', function (): void {
    Console::pending('profiles:cooldown', ['account_id' => 7, 'seconds' => 600])->assertSuccessful()->run();

    expect(Cache::get('upstream:cooldown:7'))->toBe(app(Clock::class)->now()->getTimestamp() + 600);
});

it('refuses a cooldown that is not positive', function (string $account_id, string $seconds): void {
    Console::pending('profiles:cooldown', ['account_id' => $account_id, 'seconds' => $seconds])->assertFailed()->run();

    expect(Cache::get('upstream:cooldown:7'))->toBeNull();
})->with([
    'zero seconds' => ['7', '0'],
    'negative seconds' => ['7', '-5'],
    'text seconds' => ['7', 'ten'],
    'text account' => ['seven', '600'],
]);
