<?php

declare(strict_types=1);

use App\Shared\Logging\RedactSecretsProcessor;
use Illuminate\Log\Logger as IlluminateLogger;
use Illuminate\Support\Facades\Log;
use Monolog\Level;
use Monolog\Logger;
use Monolog\LogRecord;
use Tests\TestCase;

pest()->extend(TestCase::class);

beforeEach(function (): void {
    config(['upstream.onlyfans.session_cookie' => 'cookie-sentinel-4f2a9c', 'upstream.onlyfans.user_id' => 'token-sentinel-81b3e0', 'upstream.onlyfans.user_agent' => 'short']);
});

/**
 * @param  array<string, mixed>  $context
 */
function redactRecord(string $message, array $context = []): LogRecord
{
    return app(RedactSecretsProcessor::class)->redact(new LogRecord(new DateTimeImmutable('2026-12-20 10:00:00'), 'refresh', Level::Info, $message, $context));
}

it('redacts configured credentials inside longer strings', function (): void {
    $record = redactRecord('sent Cookie=cookie-sentinel-4f2a9c; path=/', ['note' => 'id token-sentinel-81b3e0 seen']);

    expect($record->message)->toBe('sent Cookie=[redacted]; path=/')
        ->and($record->context['note'])->toBe('id [redacted] seen');
});

it('redacts secret keys and header names at any depth', function (): void {
    $record = redactRecord('request', [
        'headers' => ['Authorization' => 'Bearer x', 'Set-Cookie' => 'a=b', 'Proxy-Authorization' => 'y', 'Accept' => 'application/json'],
        'nested' => ['deeper' => ['api_token' => 'z', 'Password' => 'p', 'session_id' => 's', 'request_signature' => 'q', 'client_secret' => 'r']],
        'likes' => 121000,
    ]);

    expect($record->context)->toBe([
        'headers' => ['Authorization' => '[redacted]', 'Set-Cookie' => '[redacted]', 'Proxy-Authorization' => '[redacted]', 'Accept' => 'application/json'],
        'nested' => ['deeper' => ['api_token' => '[redacted]', 'Password' => '[redacted]', 'session_id' => '[redacted]', 'request_signature' => '[redacted]', 'client_secret' => '[redacted]']],
        'likes' => 121000,
    ]);
});

it('keeps short configured values that would match too much', function (): void {
    expect(redactRecord('a short user agent')->message)->toBe('a short user agent');
});

it('scrubs credentials out of a logged exception', function (): void {
    $context = redactRecord('boom', ['exception' => new RuntimeException('failed with cookie-sentinel-4f2a9c')])->context;

    expect($context['exception'])->toBeString()->toContain('RuntimeException')->toContain('[redacted]')->not->toContain('cookie-sentinel-4f2a9c');
});

it('is attached to every file and stream channel', function (string $channel): void {
    $channel_logger = Log::channel($channel);
    $logger = $channel_logger instanceof IlluminateLogger ? $channel_logger->getLogger() : null;
    $processors = $logger instanceof Logger ? $logger->getProcessors() : [];

    expect(collect($processors)->contains(fn (mixed $processor): bool => $processor instanceof Closure && new ReflectionFunction($processor)->getClosureThis() instanceof RedactSecretsProcessor))->toBeTrue();
})->with(['single', 'daily', 'stderr', 'refresh']);
