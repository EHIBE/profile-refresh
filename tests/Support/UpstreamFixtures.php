<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

final class UpstreamFixtures
{
    public static function body(string $file): string
    {
        $path = __DIR__.'/../Fixtures/upstream/'.basename($file);
        $body = is_file($path) ? file_get_contents($path) : false;

        if ($body === false) {
            throw new RuntimeException("Unknown upstream fixture {$file}.");
        }

        return $body;
    }
}
