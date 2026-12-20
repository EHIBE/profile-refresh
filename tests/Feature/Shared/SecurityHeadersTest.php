<?php

declare(strict_types=1);

use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

beforeEach(function (): void {
    Route::middleware('web')->get('security-headers-test', fn (Vite $vite): string => (string) $vite->cspNonce());
});

it('sends the baseline security headers', function (): void {
    get('/security-headers-test')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
});

it('shares a fresh csp nonce with vite on every request', function (): void {
    $first = get('/security-headers-test');
    $second = get('/security-headers-test');

    $nonce = $first->content();

    expect($nonce)->toHaveLength(40)
        ->and($first->headers->get('Content-Security-Policy'))->toContain("script-src 'self' 'nonce-{$nonce}'")
        ->and($first->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'")
        ->and($second->content())->not->toBe($nonce);
});

it('locks api responses down to no content sources', function (): void {
    getJson('/api/v1/nowhere')
        ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
});

it('sends hsts only over https', function (): void {
    get('/security-headers-test')->assertHeaderMissing('Strict-Transport-Security');

    get('https://localhost/security-headers-test')
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

it('allows the vite dev server while it is running in local', function (): void {
    config(['app.env' => 'local']);
    $hot_file = tempnam(sys_get_temp_dir(), 'vite-hot');
    file_put_contents($hot_file, 'http://localhost:5173');
    app(Vite::class)->useHotFile($hot_file);

    $policy = get('/security-headers-test')->headers->get('Content-Security-Policy');

    unlink($hot_file);

    expect($policy)->toContain('http://localhost:5173 ws://localhost:5173');
});
