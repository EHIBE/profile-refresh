<?php

declare(strict_types=1);

namespace Tests\Support;

use Symfony\Component\Process\Process;

final class Shell
{
    /**
     * @param  list<string>  $arguments
     */
    public static function run(array $arguments, ?string $working_directory = null): Process
    {
        $shell = self::binary();

        $process = new Process([$shell, ...$arguments], $working_directory, [
            'PATH' => dirname($shell).PATH_SEPARATOR.getenv('PATH'),
        ]);
        $process->run();

        return $process;
    }

    private static function binary(): string
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return '/bin/sh';
        }

        $exec_path = new Process(['git', '--exec-path']);
        $exec_path->mustRun();

        return dirname(trim($exec_path->getOutput()), 3).'/usr/bin/sh.exe';
    }
}
