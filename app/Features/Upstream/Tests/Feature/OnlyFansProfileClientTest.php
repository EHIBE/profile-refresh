<?php

declare(strict_types=1);

use App\Features\Upstream\Actions\Engines\ParseProfilePayloadEngine;
use App\Features\Upstream\DTOs\ParsePayloadInput;
use App\Features\Upstream\Exceptions\UpstreamDisabledException;
use App\Features\Upstream\Exceptions\UpstreamHostNotAllowedException;
use App\Features\Upstream\Support\OnlyFansProfileClient;
use App\Shared\Core\Clock;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\FrozenClock;
use Tests\Support\UpstreamFixtures;

beforeEach(function (): void {
    Http::preventStrayRequests();
    Http::fake();
    config([
        'upstream.allowed_hosts' => ['laravel.test', 'onlyfans.test'],
        'upstream.onlyfans.base_url' => 'https://onlyfans.test/api',
        'upstream.onlyfans.api_key' => 'test-api-key',
    ]);
});

it('refuses to run while disabled or off the guard', function (string $driver, bool $enabled, string $base_url, string $exception): void {
    config([
        'upstream.driver' => $driver,
        'upstream.onlyfans.enabled' => $enabled,
        'upstream.onlyfans.base_url' => $base_url,
    ]);

    expect(fn (): mixed => app(OnlyFansProfileClient::class)->fetch('madison420ivy'))->toThrow($exception);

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

it('refuses to run without an api key', function (): void {
    config(['upstream.driver' => 'onlyfans', 'upstream.onlyfans.enabled' => true, 'upstream.onlyfans.api_key' => '']);

    expect(fn (): mixed => app(OnlyFansProfileClient::class)->fetch('madison420ivy'))->toThrow(UpstreamDisabledException::class);

    Http::assertNothingSent();
});

it('fetches a live profile with the api key and returns it in the new format', function (): void {
    config(['upstream.driver' => 'onlyfans', 'upstream.onlyfans.enabled' => true]);
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake(['onlyfans.test/*' => Http::response(UpstreamFixtures::body('fansapi_profile.json'))]);

    $response = app(OnlyFansProfileClient::class)->fetch('madison420ivy');
    $parsed = new ParseProfilePayloadEngine()->execute(new ParsePayloadInput($response->body, $response->body_bytes, false, 'madison420ivy', 65536));

    expect($parsed->failure)->toBeNull()
        ->and($parsed->likes)->toBe(121000)
        ->and($parsed->revision)->toBe(1797760800000)
        ->and($parsed->display_name)->toBe('Synthetic Name')
        ->and($parsed->details)->toEqual([
            'id' => 123,
            'about' => 'Synthetic bio.',
            'avatar_url' => 'https://public.onlyfans.invalid/avatar.jpg',
            'header_url' => 'https://public.onlyfans.invalid/header.jpg',
            'posts_count' => 2,
            'photos_count' => 3,
            'videos_count' => 4,
            'subscribe_price' => 9.99,
            'is_verified' => true,
            'joined_at' => '2025-01-01T01:01:01+00:00',
            'website' => 'https://example.invalid',
        ]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://onlyfans.test/api/profiles/madison420ivy?fresh=true'
        && $request->hasHeader('Authorization', 'Bearer test-api-key'));
});

it('passes errors and unexpected bodies through unchanged', function (string $body, int $status): void {
    config(['upstream.driver' => 'onlyfans', 'upstream.onlyfans.enabled' => true]);
    Http::swap(new Factory);
    Http::fake(['onlyfans.test/*' => Http::response($body, $status)]);

    $response = app(OnlyFansProfileClient::class)->fetch('madison420ivy');

    expect($response->status)->toBe($status)->and($response->body)->toBe($body);
})->with([
    'unauthorized' => ['{"error":"Unauthorized."}', 401],
    'rate limited' => ['', 429],
    'not json' => ['<html></html>', 200],
    'no data object' => ['{"data":null}', 200],
]);
