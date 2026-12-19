<?php

declare(strict_types=1);

use App\Shared\Http\WebRouteGroup;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\get;

it('registers feature routes behind the web middleware group', function (): void {
    WebRouteGroup::register(base_path('tests/Fixtures/routes.php'));
    Route::getRoutes()->refreshNameLookups();

    $route = Route::getRoutes()->getByName('fixture.route.show');

    expect($route?->uri())->toBe('route-group-fixture')
        ->and($route?->gatherMiddleware())->toBe(['web']);

    get('/route-group-fixture')->assertOk()->assertSee('fixture');
});
