<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class SecurityHeaders
{
    private const int HSTS_MAX_AGE = 31536000;

    private const string API_POLICY = "default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'";

    public function __construct(
        private Vite $vite,
        private Repository $config,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = $this->vite->useCspNonce();

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->set('Content-Security-Policy', $request->is('api/*') ? self::API_POLICY : $this->pagePolicy($nonce));

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age='.self::HSTS_MAX_AGE.'; includeSubDomains');
        }

        return $response;
    }

    private function pagePolicy(string $nonce): string
    {
        $dev_server = $this->devServerSources();

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'{$dev_server}",
            "style-src 'self' 'nonce-{$nonce}'{$dev_server}",
            "img-src 'self' data:",
            "font-src 'self'{$dev_server}",
            "connect-src 'self'{$dev_server}",
            "object-src 'none'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ]);
    }

    private function devServerSources(): string
    {
        if ($this->config->get('app.env') !== 'local' || ! $this->vite->isRunningHot()) {
            return '';
        }

        $origin = trim((string) file_get_contents($this->vite->hotFile()));

        return ' '.$origin.' '.preg_replace('#^http#', 'ws', $origin);
    }
}
