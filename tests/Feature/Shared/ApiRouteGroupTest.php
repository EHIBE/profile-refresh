<?php

declare(strict_types=1);

use App\Shared\Http\ApiRouteGroup;
use App\Shared\Http\RateLimiters;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\getJson;

beforeEach(function (): void {
    config(['rate_limits.api_per_minute' => 2]);
    ApiRouteGroup::register(base_path('tests/Fixtures/routes.php'));
    Route::getRoutes()->refreshNameLookups();
});

it('registers feature api routes under api v1 with the api limiter', function (): void {
    $route = Route::getRoutes()->getByName('fixture.route.show');

    expect($route?->uri())->toBe('api/v1/route-group-fixture')
        ->and($route?->gatherMiddleware())->toBe(['api', 'throttle:'.RateLimiters::API]);
});

it('refuses requests over the limit with a logged problem response', function (): void {
    $log = Log::spy();

    getJson('/api/v1/route-group-fixture')->assertOk();
    getJson('/api/v1/route-group-fixture')->assertOk();

    getJson('/api/v1/route-group-fixture')
        ->assertTooManyRequests()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertHeader('Retry-After')
        ->assertJsonPath('type', 'http://localhost/problems/rate_limited');

    $log->shouldHaveReceived('warning')->once()->withArgs(
        fn (string $message, array $context): bool => $message === 'Rate limit exceeded.'
            && $context['limiter'] === RateLimiters::API
            && $context['route'] === 'fixture.route.show',
    );
});
