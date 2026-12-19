<?php

declare(strict_types=1);

use Symfony\Component\Process\Process;

it('reports only the variables that are not snake case', function (): void {
    $root = dirname(__DIR__, 4);

    $process = new Process([
        PHP_BINARY,
        $root.'/vendor/bin/phpstan',
        'analyse',
        '--configuration='.$root.'/tests/Fixtures/PHPStan/rule.neon',
        '--error-format=json',
        '--no-progress',
        $root.'/tests/Fixtures/PHPStan/Variables.php',
    ], env: ['PAO_DISABLE' => '1']);
    $process->run();

    expect($process->getOutput())
        ->json()->toHaveKey('totals.file_errors', 3)
        ->and($process->getOutput())
        ->toContain('Variable $userName must be snake_case (e.g. $user_name).')
        ->toContain('Variable $parseHTTPHeader must be snake_case (e.g. $parse_http_header).')
        ->not->toContain('$request_id')
        ->not->toContain('$line_2')
        ->not->toContain('$_SERVER');
});
