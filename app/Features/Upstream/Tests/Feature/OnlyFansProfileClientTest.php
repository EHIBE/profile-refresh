<?php

declare(strict_types=1);

use App\Features\Upstream\Exceptions\UpstreamDisabledException;
use App\Features\Upstream\Exceptions\UpstreamHostNotAllowedException;
use App\Features\Upstream\Support\OnlyFansProfileClient;
use Illuminate\Support\Facades\Http;
use Tests\Support\Thrown;

beforeEach(function (): void {
    Http::preventStrayRequests();
    Http::fake();
    config([
        'upstream.allowed_hosts' => ['laravel.test', 'onlyfans.test'],
        'upstream.onlyfans.base_url' => 'https://onlyfans.test/api',
    ]);
});

it('refuses to run while disabled or off the guard', function (string $driver, bool $enabled, string $base_url, string $exception): void {
    config([
        'upstream.driver' => $driver,
        'upstream.onlyfans.enabled' => $enabled,
        'upstream.onlyfans.base_url' => $base_url,
    ]);

    Thrown::by(fn (): mixed => app(OnlyFansProfileClient::class)->fetch('madison420ivy'), $exception);

    Http::assertNothingSent();
})->with([
    'default fake driver' => ['fake', false, 'https://onlyfans.test/api', UpstreamDisabledException::class],
    'onlyfans driver not enabled' => ['onlyfans', false, 'https://onlyfans.test/api', UpstreamDisabledException::class],
    'enabled without the onlyfans driver' => ['fake', true, 'https://onlyfans.test/api', UpstreamDisabledException::class],
    'enabled over plain http' => ['onlyfans', true, 'http://onlyfans.test/api', UpstreamHostNotAllowedException::class],
    'enabled on an unlisted host' => ['onlyfans', true, 'https://elsewhere.test/api', UpstreamHostNotAllowedException::class],
    'enabled without a base url' => ['onlyfans', true, '', UpstreamHostNotAllowedException::class],
]);

it('defaults to the fake driver with the adapter off', function (): void {
    expect(config('upstream.driver'))->toBe('fake')
        ->and(config('upstream.onlyfans.enabled'))->toBeFalse();
});
