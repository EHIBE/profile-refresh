<?php

declare(strict_types=1);

use App\Shared\Core\Clock;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\PendingCommand;
use Tests\Support\FrozenClock;

use function Pest\Laravel\artisan;

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
});

it('cools an account by hand', function (): void {
    expect(artisan('profiles:cooldown', ['account_id' => 7, 'seconds' => 600]))->toBeInstanceOf(PendingCommand::class)->assertSuccessful()
        ->and(Cache::get('upstream:cooldown:7'))->toBe(app(Clock::class)->now()->getTimestamp() + 600);
});

it('refuses a cooldown that is not positive', function (string $account_id, string $seconds): void {
    expect(artisan('profiles:cooldown', ['account_id' => $account_id, 'seconds' => $seconds]))->toBeInstanceOf(PendingCommand::class)->assertFailed()
        ->and(Cache::get('upstream:cooldown:7'))->toBeNull();
})->with([
    'zero seconds' => ['7', '0'],
    'negative seconds' => ['7', '-5'],
    'text seconds' => ['7', 'ten'],
    'text account' => ['seven', '600'],
]);
