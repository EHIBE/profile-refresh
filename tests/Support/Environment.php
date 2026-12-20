<?php

declare(strict_types=1);

namespace Tests\Support;

final class Environment
{
    public static function use(string $environment): void
    {
        app()->detectEnvironment(fn (): string => $environment);
        config(['app.env' => $environment]);
    }
}
