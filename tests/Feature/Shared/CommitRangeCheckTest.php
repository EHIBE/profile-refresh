<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\Shell;

/**
 * @param  list<string>  $arguments
 */
function gitIn(string $repository, array $arguments): void
{
    new Process(['git', ...$arguments], $repository)->mustRun();
}

function commitIn(string $repository, string $email, string $message): void
{
    gitIn($repository, ['-c', 'user.name=Tester', '-c', 'user.email='.$email, '-c', 'commit.gpgsign=false', 'commit', '--quiet', '--allow-empty', '--no-verify', '-m', $message]);
}

function checkLastCommit(string $email, string $message): Process
{
    $repository = sys_get_temp_dir().'/prf-range-'.bin2hex(random_bytes(6));
    File::ensureDirectoryExists($repository);

    try {
        gitIn($repository, ['init', '--quiet']);
        commitIn($repository, 'dxmaquilang@gmail.com', 'chore: [PRF-1] Start');
        commitIn($repository, $email, $message);

        return Shell::run([base_path('.husky/check-commit-range'), 'HEAD~1..HEAD'], $repository);
    } finally {
        File::deleteDirectory($repository);
    }
}

it('passes commits by the project author without attribution', function (): void {
    expect(checkLastCommit('dxmaquilang@gmail.com', 'feat: [PRF-2] Add upload')->getExitCode())->toBe(0);
});

it('blocks commits by another author', function (): void {
    $process = checkLastCommit('someone@example.com', 'feat: [PRF-2] Add upload');

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('authored by someone@example.com');
});

it('blocks commits with an attribution marker in the body', function (): void {
    $process = checkLastCommit('dxmaquilang@gmail.com', "feat: [PRF-2] Add upload\n\nCo-Authored-By: Bot <noreply@anthropic.com>");

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('attribution marker');
});

it('blocks a range git cannot resolve', function (): void {
    $process = Shell::run([base_path('.husky/check-commit-range'), 'deadbeef..HEAD'], base_path());

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('cannot list commits');
});
