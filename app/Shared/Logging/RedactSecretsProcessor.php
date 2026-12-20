<?php

declare(strict_types=1);

namespace App\Shared\Logging;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Log\Logger;
use Monolog\Logger as Monolog;
use Monolog\LogRecord;
use Throwable;

final readonly class RedactSecretsProcessor
{
    public const string MASK = '[redacted]';

    private const int MIN_SECRET_LENGTH = 8;

    private const array SECRET_KEY_PARTS = ['token', 'secret', 'password', 'signature', 'session', 'cookie', 'authorization'];

    private const array CREDENTIAL_KEYS = ['upstream.onlyfans.session_cookie', 'upstream.onlyfans.user_id', 'upstream.onlyfans.signing_rules_sha256'];

    public function __construct(private Repository $config) {}

    public function __invoke(Logger $logger): void
    {
        $monolog = $logger->getLogger();

        if ($monolog instanceof Monolog) {
            $monolog->pushProcessor($this->redact(...));
        }
    }

    public function redact(LogRecord $record): LogRecord
    {
        $secrets = $this->secrets();

        return $record->with(
            message: self::scrub($record->message, $secrets),
            context: self::clean($record->context, $secrets),
            extra: self::clean($record->extra, $secrets),
        );
    }

    public function scrubText(string $text): string
    {
        return self::scrub($text, $this->secrets());
    }

    /**
     * @return list<string>
     */
    private function secrets(): array
    {
        $secrets = [];

        foreach (self::CREDENTIAL_KEYS as $key) {
            $value = $this->config->get($key);

            if (! is_string($value)) {
                continue;
            }

            $parts = preg_split('/[;,=\s]+/', $value);

            foreach ([$value, ...($parts === false ? [] : $parts)] as $candidate) {
                if (strlen($candidate) >= self::MIN_SECRET_LENGTH) {
                    $secrets[] = $candidate;
                }
            }
        }

        $secrets = array_values(array_unique($secrets));
        usort($secrets, fn (string $left, string $right): int => strlen($right) <=> strlen($left));

        return $secrets;
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @param  list<string>  $secrets
     * @return array<array-key, mixed>
     */
    private static function clean(array $values, array $secrets): array
    {
        foreach ($values as $key => $value) {
            $values[$key] = match (true) {
                is_string($key) && self::isSecretKey($key) => self::MASK,
                is_array($value) => self::clean($value, $secrets),
                is_string($value) => self::scrub($value, $secrets),
                $value instanceof Throwable => self::scrub((string) $value, $secrets),
                default => $value,
            };
        }

        return $values;
    }

    private static function isSecretKey(string $key): bool
    {
        $lowered = strtolower($key);

        return array_any(self::SECRET_KEY_PARTS, fn (string $part): bool => str_contains($lowered, $part));
    }

    /**
     * @param  list<string>  $secrets
     */
    private static function scrub(string $text, array $secrets): string
    {
        return $secrets === [] ? $text : str_replace($secrets, self::MASK, $text);
    }
}
