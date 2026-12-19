<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use Tests\Support\QueryCounter;

it('counts the queries run inside the callback only', function (): void {
    User::factory()->count(3)->create();

    expect(QueryCounter::count(fn (): int => User::query()->count()))->toBe(1)
        ->and(QueryCounter::count(fn (): null => null))->toBe(0);
});

it('counts one query per lookup', function (): void {
    $users = User::factory()->count(2)->create();

    expect(QueryCounter::count(fn () => $users->each(fn (User $user): ?User => User::query()->find($user->id))))->toBe(2);
});
