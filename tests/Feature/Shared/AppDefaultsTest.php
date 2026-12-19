<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;

use function Pest\Laravel\artisan;

function bootAppIn(string $environment): void
{
    app()->detectEnvironment(fn (): string => $environment);
    new AppServiceProvider(app())->boot();
}

afterEach(function (): void {
    bootAppIn('testing');
});

it('creates immutable dates', function (): void {
    expect(Date::now())->toBeInstanceOf(CarbonImmutable::class);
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

    artisan('db:wipe', ['--force' => true])->assertFailed();
});
