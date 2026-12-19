<?php

declare(strict_types=1);

use Symfony\Component\Process\Process;

function shellBinary(): string
{
    if (PHP_OS_FAMILY !== 'Windows') {
        return '/bin/sh';
    }

    $exec_path = new Process(['git', '--exec-path']);
    $exec_path->mustRun();

    return dirname(trim($exec_path->getOutput()), 3).'/usr/bin/sh.exe';
}

function runCommitMsgHook(string $message): Process
{
    $message_file = tempnam(sys_get_temp_dir(), 'commit-msg');
    file_put_contents($message_file, $message);

    $shell = shellBinary();
    $process = new Process([$shell, base_path('.husky/commit-msg'), $message_file], env: ['PATH' => dirname($shell).PATH_SEPARATOR.getenv('PATH')]);
    $process->run();

    unlink($message_file);

    return $process;
}

it('accepts a one line message with a type and PRF ticket', function (): void {
    expect(runCommitMsgHook("feat: [PRF-12] Add profile photo upload\n")->getExitCode())->toBe(0);
});

it('rejects a message without the PRF ticket', function (string $message): void {
    $process = runCommitMsgHook($message);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('Invalid commit message');
})->with([
    'no ticket' => ["feat: Add profile photo upload\n"],
    'wrong project' => ["feat: [SEMS-12] Add profile photo upload\n"],
    'unknown type' => ["feature: [PRF-12] Add profile photo upload\n"],
]);

it('rejects attribution markers on any line, in any case', function (string $message, string $line): void {
    $process = runCommitMsgHook($message);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain("attribution marker on line {$line}");
})->with([
    'co-author trailer' => ["feat: [PRF-12] Add upload\n\nCo-Authored-By: Someone <someone@example.com>\n", '3'],
    'lowercase co-author' => ["feat: [PRF-12] Add upload\n\nco-authored-by: someone\n", '3'],
    'generated with' => ["feat: [PRF-12] Generated with a tool\n", '1'],
    'tool name' => ["feat: [PRF-12] Add upload via CLAUDE CODE\n", '1'],
    'bot address' => ["feat: [PRF-12] Add upload\nnoreply@anthropic.com\n", '2'],
]);

it('rejects a second line', function (): void {
    $process = runCommitMsgHook("feat: [PRF-12] Add upload\n\nExplain the upload here.\n");

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('must be one line, found more on line 3');
});

it('ignores git comment lines', function (): void {
    expect(runCommitMsgHook("fix: [PRF-3] Trim names\n# Please enter the commit message\n")->getExitCode())->toBe(0);
});

it('lets merge and revert messages through', function (string $message): void {
    expect(runCommitMsgHook($message)->getExitCode())->toBe(0);
})->with([
    'merge' => ["Merge branch 'main' into feature\n"],
    'revert' => ["Revert \"feat: [PRF-12] Add upload\"\n\nThis reverts commit 0123abc.\n"],
]);
