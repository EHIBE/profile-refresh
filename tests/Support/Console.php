<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Testing\PendingCommand;
use LogicException;

use function Pest\Laravel\artisan;

final class Console
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function pending(string $command, array $parameters = []): PendingCommand
    {
        $pending = artisan($command, $parameters);

        return $pending instanceof PendingCommand ? $pending : throw new LogicException('Mocked console output is disabled.');
    }
}
