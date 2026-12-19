<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

function bootAppIn(string $environment): void
{
    app()->detectEnvironment(fn (): string => $environment);
    new AppServiceProvider(app())->boot();
}

afterEach(function (): void {
    bootAppIn('testing');
});

it('creates immutable dates', function (): void {
    expect(Date::now()::class)->toBe(CarbonImmutable::class);
});

it('keeps models strict outside production', function (): void {
    expect(Model::preventsLazyLoading())->toBeTrue()
        ->and(Model::preventsSilentlyDiscardingAttributes())->toBeTrue()
        ->and(Model::preventsAccessingMissingAttributes())->toBeTrue();
});

it('relaxes strict models in production', function (): void {
    bootAppIn('production');

    expect(Model::preventsLazyLoading())->toBeFalse();
});

it('refuses destructive database commands in production', function (): void {
    bootAppIn('production');

    expect(Artisan::call('db:wipe', ['--force' => true]))->toBe(1);
});

it('rejects weak passwords', function (string $password): void {
    expect(Validator::make(['password' => $password], ['password' => Password::defaults()])->fails())->toBeTrue();
})->with([
    'too short' => ['Ab1!short'],
    'no uppercase' => ['lowercase-only-1!'],
    'no number' => ['NoNumbersHere!!'],
    'no symbol' => ['NoSymbols12345'],
]);

it('accepts a strong password', function (): void {
    expect(Validator::make(['password' => 'Correct-Horse-42'], ['password' => Password::defaults()])->passes())->toBeTrue();
});

it('forces https links when the app url is https', function (): void {
    config(['app.url' => 'https://profile.example.com']);
    bootAppIn('testing');

    expect(url('/home'))->toStartWith('https://');

    URL::forceScheme(null);
});

it('keeps the request scheme when the app url is http', function (): void {
    expect(url('/home'))->toStartWith('http://');
});

it('checks passwords against breach data in production', function (): void {
    bootAppIn('production');

    expect(Password::defaults()->appliedRules()['uncompromised'])->toBeTrue();
});

it('finds model factories by class name in database factories', function (): void {
    expect(Factory::resolveFactoryName('App\\Features\\Accounts\\Models\\User'))->toBe('Database\\Factories\\UserFactory');
});
