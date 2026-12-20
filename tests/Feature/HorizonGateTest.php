<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\Support\Environment;

use function Pest\Laravel\get;

afterEach(function (): void {
    Environment::use('testing');
});

it('hides Horizon outside local', function (string $environment): void {
    Environment::use($environment);

    get('/horizon')->assertForbidden();
})->with(Environment::nonLocal());

it('decides Horizon access only through the gate', function (): void {
    Environment::use('local');
    Gate::define('viewHorizon', fn (?User $user = null): bool => false);

    get('/horizon')->assertForbidden();
});
