<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;

it('hashes the password when it is set', function (): void {
    $user = User::factory()->createOne(['password' => 'Correct-Horse-42']);

    expect($user->password)->not->toBe('Correct-Horse-42')
        ->and(Hash::check('Correct-Horse-42', $user->password))->toBeTrue();
});

it('never serializes the password or remember token', function (): void {
    $user = User::factory()->createOne();

    expect($user->toArray())->not->toHaveKeys(['password', 'remember_token'])
        ->toHaveKeys(['id', 'name', 'email']);
});

it('only mass assigns name, email and password', function (): void {
    expect(new User()->getFillable())->toBe(['name', 'email', 'password']);
});

it('stores email verification as an immutable date', function (): void {
    $user = User::factory()->createOne();

    expect($user->email_verified_at)->toBeInstanceOf(CarbonImmutable::class);
});

it('marks a user unverified with the factory state', function (): void {
    expect(User::factory()->unverified()->createOne()->email_verified_at)->toBeNull();
});

it('keeps email addresses unique', function (): void {
    User::factory()->createOne(['email' => 'taken@example.com']);

    expect(fn (): User => User::factory()->createOne(['email' => 'taken@example.com']))
        ->toThrow(UniqueConstraintViolationException::class);
});
