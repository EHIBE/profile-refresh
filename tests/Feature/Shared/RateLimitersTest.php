<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Shared\Http\ApiRouteGroup;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

beforeEach(function (): void {
    config(['rate_limits.api_per_minute' => 1]);
    ApiRouteGroup::register(base_path('tests/Fixtures/routes.php'));
    Route::getRoutes()->refreshNameLookups();
});

it('reads the api limit from config', function (): void {
    getJson('/api/v1/route-group-fixture')->assertOk()->assertHeader('X-RateLimit-Limit', '1');
    getJson('/api/v1/route-group-fixture')->assertTooManyRequests();
});

it('gives each signed in user a separate budget', function (): void {
    actingAs(User::factory()->createOne());
    getJson('/api/v1/route-group-fixture')->assertOk();
    getJson('/api/v1/route-group-fixture')->assertTooManyRequests();

    actingAs(User::factory()->createOne());
    getJson('/api/v1/route-group-fixture')->assertOk();
});
