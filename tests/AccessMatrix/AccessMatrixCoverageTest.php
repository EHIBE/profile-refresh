<?php

declare(strict_types=1);

use App\Features\Home\Http\Controllers\ShowHomeController;
use Illuminate\Support\Facades\Route;
use Tests\AccessMatrix\AccessMatrix;
use Tests\AccessMatrix\MatrixRow;
use Tests\AccessMatrix\ProtectedSurface;

it('lists every action ability in the access matrix', function (): void {
    $required = ProtectedSurface::abilities(base_path('app/Features'), 'App\\Features');

    expect(ProtectedSurface::missing($required, AccessMatrix::abilities()))->toBeEmpty();
});

it('lists every authenticated or feature route in the access matrix', function (): void {
    expect(ProtectedSurface::missing(ProtectedSurface::authenticatedRouteNames(), AccessMatrix::routes()))->toBeEmpty();
});

it('only allows actors the matrix knows about', function (): void {
    $allowed_actors = array_merge([], ...array_map(fn (MatrixRow $row): array => $row->allowed, AccessMatrix::rows()));

    expect(array_values(array_diff($allowed_actors, AccessMatrix::ACTORS)))->toBeEmpty();
});

it('finds an action ability that is missing from the matrix', function (): void {
    $found = ProtectedSurface::abilities(base_path('tests/Fixtures/AccessMatrix'), 'Tests\\Fixtures\\AccessMatrix');

    expect($found)->toBe(['fixture.act'])
        ->and(ProtectedSurface::missing($found, AccessMatrix::abilities()))->toBe(['fixture.act']);
});

it('finds an authenticated route that is missing from the matrix', function (): void {
    Route::middleware(['web', 'auth'])->get('probe/protected', fn (): string => 'ok')->name('probe.protected.show');
    Route::getRoutes()->refreshNameLookups();

    $names = ProtectedSurface::authenticatedRouteNames();

    expect($names)->toContain('probe.protected.show')
        ->and(ProtectedSurface::missing($names, AccessMatrix::routes()))->toContain('probe.protected.show');
});

it('reports a feature guest route without a row', function (): void {
    Route::get('/probe-guest', ShowHomeController::class)->name('probe.guest.show');
    Route::getRoutes()->refreshNameLookups();

    expect(ProtectedSurface::missing(ProtectedSurface::authenticatedRouteNames(), AccessMatrix::routes()))->toBe(['probe.guest.show']);
});
