<?php

declare(strict_types=1);

use App\Features\Upstream\Support\GuardedUpstreamRequest;
use GuzzleHttp\Promise\FulfilledPromise;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Http;
use Tests\Support\CountingStream;

beforeEach(function (): void {
    Http::preventStrayRequests();
});

it('reads at most the cap from a huge stream', function (): void {
    $stream = new CountingStream(10 * 1024 * 1024);
    $warm_up = new CountingStream(16);
    Http::fake(fn (): FulfilledPromise => new FulfilledPromise(new Response(200, [], $warm_up->eof() ? $stream : $warm_up)));
    app(GuardedUpstreamRequest::class)->get('http://laravel.test/fake-upstream', 'madison420ivy');

    memory_reset_peak_usage();
    $baseline = memory_get_peak_usage();

    $response = app(GuardedUpstreamRequest::class)->get('http://laravel.test/fake-upstream', 'madison420ivy');

    expect($stream->bytesRead())->toBeLessThanOrEqual(65537)
        ->and($response->truncated)->toBeTrue()
        ->and($response->body_bytes)->toBe(65537)
        ->and($response->status)->toBe(200)
        ->and(memory_get_peak_usage() - $baseline)->toBeLessThan(1024 * 1024);
});

it('refuses a declared body above the cap before reading', function (): void {
    $stream = new CountingStream(10 * 1024 * 1024);
    Http::fake(fn (): FulfilledPromise => new FulfilledPromise(new Response(200, ['Content-Length' => (string) (10 * 1024 * 1024)], $stream)));

    $response = app(GuardedUpstreamRequest::class)->get('http://laravel.test/fake-upstream', 'madison420ivy');

    expect($stream->bytesRead())->toBe(0)
        ->and($response->truncated)->toBeTrue()
        ->and($response->body)->toBeEmpty()
        ->and($response->body_bytes)->toBe(0);
});

it('reads a body under the cap in full', function (): void {
    Http::fake(['laravel.test/*' => Http::response('{"ok":true}', 200)]);

    $response = app(GuardedUpstreamRequest::class)->get('http://laravel.test/fake-upstream', 'madison420ivy');

    expect($response->body)->toBe('{"ok":true}')
        ->and($response->body_bytes)->toBe(11)
        ->and($response->truncated)->toBeFalse();
});
