<?php

declare(strict_types=1);

namespace App\Features\Upstream\Support;

use App\Features\Upstream\Contracts\UpstreamProfileClient;
use App\Features\Upstream\DTOs\UpstreamGuardSettingsData;
use App\Features\Upstream\DTOs\UpstreamResponseData;
use App\Features\Upstream\Enums\TransportFailureEnum;
use App\Features\Upstream\Exceptions\InvalidUsernameException;
use App\Features\Upstream\Exceptions\UpstreamHostNotAllowedException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use RuntimeException;

final readonly class GuardedUpstreamRequest
{
    private const int READ_CHUNK_BYTES = 8192;

    private const int NANOSECONDS_PER_MILLISECOND = 1_000_000;

    private const array DEFAULT_PORTS = ['http' => 80, 'https' => 443];

    public function __construct(
        private Factory $http,
        private UpstreamGuardSettingsData $settings,
    ) {}

    /**
     * @param  array<string, string>  $headers
     * @param  array<string, string>  $query
     */
    public function get(string $base_url, string $username, array $headers = [], int $attempts = 1, array $query = []): UpstreamResponseData
    {
        $url = $this->profileUrl($base_url, $username);
        $started_at = hrtime(true);

        try {
            $response = $this->pendingRequest($headers, $attempts)->get($url, $query);
        } catch (ConnectionException $exception) {
            return $this->transportFailure(self::transportFailureFrom($exception), $started_at);
        }

        return $this->read($response, $started_at);
    }

    private function profileUrl(string $base_url, string $username): string
    {
        if (preg_match('/\A'.UpstreamProfileClient::USERNAME_PATTERN.'\z/', $username) !== 1) {
            throw InvalidUsernameException::rejected();
        }

        if (! $this->isAllowed($base_url)) {
            throw UpstreamHostNotAllowedException::forBaseUrl();
        }

        return rtrim($base_url, '/').'/profiles/'.rawurlencode($username);
    }

    private function isAllowed(string $base_url): bool
    {
        $parts = parse_url($base_url);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme']);

        if ($scheme !== 'https' && ($scheme !== 'http' || ! $this->settings->allows_plain_http)) {
            return false;
        }

        $origin = strtolower($parts['host']).':'.($parts['port'] ?? self::DEFAULT_PORTS[$scheme]);

        foreach ($this->settings->allowed_hosts as $allowed_host) {
            $allowed_origin = str_contains($allowed_host, ':') ? $allowed_host : $allowed_host.':'.self::DEFAULT_PORTS[$scheme];

            if (strtolower($allowed_origin) === $origin) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function pendingRequest(array $headers, int $attempts): PendingRequest
    {
        $request = $this->http
            ->withOptions(['stream' => true, 'decode_content' => false])
            ->withoutRedirecting()
            ->withHeaders(['Accept' => 'application/json', ...$headers, 'Accept-Encoding' => 'identity'])
            ->connectTimeout($this->settings->connect_timeout_seconds)
            ->timeout($this->settings->timeout_seconds);

        return $attempts > 1 ? $request->retry($attempts, 0, throw: false) : $request;
    }

    private function read(Response $response, int $started_at): UpstreamResponseData
    {
        $psr_response = $response->toPsrResponse();
        $stream = $psr_response->getBody();
        $declared_length = $psr_response->getHeaderLine('Content-Length');
        $retry_after_seconds = self::retryAfterSeconds($psr_response->getHeaderLine('Retry-After'));
        $max_bytes = $this->settings->max_bytes;

        if (ctype_digit($declared_length) && (int) $declared_length > $max_bytes) {
            $stream->close();

            return new UpstreamResponseData($response->status(), $retry_after_seconds, '', 0, true, self::elapsedMilliseconds($started_at), null);
        }

        $body = '';

        try {
            while (! $stream->eof() && strlen($body) <= $max_bytes) {
                $chunk = $stream->read(min(self::READ_CHUNK_BYTES, $max_bytes + 1 - strlen($body)));

                if ($chunk === '') {
                    break;
                }

                $body .= $chunk;
            }
        } catch (RuntimeException) {
            return $this->transportFailure(TransportFailureEnum::ReadTimeout, $started_at);
        } finally {
            $stream->close();
        }

        $body_bytes = strlen($body);

        return new UpstreamResponseData($response->status(), $retry_after_seconds, $body, $body_bytes, $body_bytes > $max_bytes, self::elapsedMilliseconds($started_at), null);
    }

    private function transportFailure(TransportFailureEnum $failure, int $started_at): UpstreamResponseData
    {
        return new UpstreamResponseData(null, null, '', 0, false, self::elapsedMilliseconds($started_at), $failure);
    }

    private static function transportFailureFrom(ConnectionException $exception): TransportFailureEnum
    {
        $message = $exception->getMessage();

        if (! str_contains($message, 'cURL error 28')) {
            return TransportFailureEnum::ConnectionFailed;
        }

        return str_contains($message, 'Connection timed out') || str_contains($message, 'Resolving timed out')
            ? TransportFailureEnum::ConnectTimeout
            : TransportFailureEnum::ReadTimeout;
    }

    private static function retryAfterSeconds(string $header): ?int
    {
        return ctype_digit($header) ? (int) $header : null;
    }

    private static function elapsedMilliseconds(int $started_at): int
    {
        return intdiv(hrtime(true) - $started_at, self::NANOSECONDS_PER_MILLISECOND);
    }
}
