<?php

declare(strict_types=1);

use App\Shared\Core\Clock;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Vite;
use Tests\Support\FrozenClock;

use function Pest\Laravel\get;

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
});

it('keeps one CSP nonce per response', function (): void {
    $response = get(route('profiles.profile.index'))->assertOk();

    preg_match("/script-src 'self' 'nonce-([^']+)'/", (string) $response->headers->get('Content-Security-Policy'), $header);
    preg_match_all('/<script\b(?![^>]*type="application\/json")[^>]*>/', (string) $response->getContent(), $scripts);

    $nonce = $header[1] ?? '';

    expect($nonce)->not->toBeEmpty()
        ->and($scripts[0])->not->toBeEmpty()
        ->and($scripts[0])->each->toContain('nonce="'.$nonce.'"');
});

it('adds no dev server origin outside local even with a hot file', function (): void {
    config(['app.env' => 'production']);
    $hot = storage_path('framework/testing/hot-'.getmypid());
    File::ensureDirectoryExists(dirname($hot));
    File::put($hot, 'http://dev-server.invalid:5173');
    Vite::useHotFile($hot);

    $policy = (string) get('/')->headers->get('Content-Security-Policy');
    File::delete($hot);

    expect($policy)->not->toContain('dev-server.invalid');
});
