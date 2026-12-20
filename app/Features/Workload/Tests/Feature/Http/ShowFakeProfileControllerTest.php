<?php

declare(strict_types=1);

use App\Features\Workload\Providers\WorkloadFeatureProvider;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Tests\Support\Environment;
use Tests\Support\UpstreamFixtures;

use function Pest\Laravel\get;

function fakeRouteRegisteredIn(string $environment, string $driver): bool
{
    Environment::use($environment);
    config(['upstream.driver' => $driver]);
    Route::setRoutes(new RouteCollection);

    app()->call([new WorkloadFeatureProvider(app()), 'boot']);
    Route::getRoutes()->refreshNameLookups();

    return Route::has('workload.fake-profile.show');
}

afterEach(function (): void {
    Environment::use('testing');
});

it('serves the fake only in local and testing', function (): void {
    Event::fake([KeyWritten::class]);

    get('/fake-upstream/profiles/madison420ivy')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/json')
        ->assertContent(UpstreamFixtures::body('new_format_rev11.json'));

    Event::assertNotDispatched(KeyWritten::class);
});

it('rejects a username outside the pattern before any store access', function (string $username): void {
    Event::fake([KeyWritten::class]);

    get('/fake-upstream/profiles/'.rawurlencode($username))->assertNotFound();

    Event::assertNotDispatched(KeyWritten::class);
})->with([
    'colon' => 'x:y',
    '65 characters' => str_repeat('a', 65),
    'double dot' => 'a..b',
    'upper case' => 'Madison420ivy',
]);

it('answers 404 for a run username without an active run', function (): void {
    Event::fake([KeyWritten::class]);

    get('/fake-upstream/profiles/busy-r1-1')->assertNotFound();
    get('/fake-upstream/profiles/someone-else')->assertNotFound();

    Event::assertNotDispatched(KeyWritten::class);
});

it('registers the fake route only for the fake driver in local and testing', function (string $environment, string $driver, bool $registered): void {
    expect(fakeRouteRegisteredIn($environment, $driver))->toBe($registered);
})->with([
    'testing fake' => ['testing', 'fake', true],
    'local fake' => ['local', 'fake', true],
    'testing onlyfans' => ['testing', 'onlyfans', false],
    'production fake' => ['production', 'fake', false],
    'staging fake' => ['staging', 'fake', false],
    'empty env fake' => ['', 'fake', false],
]);
