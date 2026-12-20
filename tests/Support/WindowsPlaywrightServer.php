<?php

declare(strict_types=1);

namespace Tests\Support;

use Pest\Browser\Contracts\PlaywrightServer;
use Pest\Browser\Exceptions\PlaywrightNotInstalledException;
use Pest\Browser\Playwright\Playwright;
use Pest\Browser\Playwright\Servers\AlreadyStartedPlaywrightServer;
use Pest\Browser\ServerManager;
use Pest\Browser\Support\PackageJsonDirectory;
use Pest\Browser\Support\Port;
use Pest\Plugins\Parallel;
use ReflectionProperty;
use RuntimeException;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;

final class WindowsPlaywrightServer implements PlaywrightServer
{
    private ?Process $process = null;

    private ?InputStream $input = null;

    public function __construct(
        private readonly string $directory,
        private readonly string $host,
        private readonly int $port,
    ) {}

    public static function install(string $operating_system = PHP_OS_FAMILY): bool
    {
        if ($operating_system !== 'Windows' || Parallel::isWorker()) {
            return false;
        }

        $server = new self(PackageJsonDirectory::find(), Playwright::host() ?? ServerManager::DEFAULT_HOST, Port::find());

        new ReflectionProperty(ServerManager::class, 'playwright')->setValue(ServerManager::instance(), $server);

        return true;
    }

    public function start(): void
    {
        if ($this->isRunning()) {
            return;
        }

        $this->input = new InputStream;

        $process = Process::fromShellCommandline(
            sprintf('node_modules\.bin\playwright run-server --host %s --port %d --mode launchServer', $this->host, $this->port),
            $this->directory,
            ['APP_URL' => sprintf('http://%s:%d', $this->host, $this->port)],
        );
        $process->setTimeout(null);
        $process->setInput($this->input);
        $process->start();
        $process->waitUntil(static fn (string $type, string $output): bool => str_contains($output, 'Listening on'));

        if (! $process->isRunning()) {
            throw new PlaywrightNotInstalledException;
        }

        $this->process = $process;

        AlreadyStartedPlaywrightServer::persist($this->host, $this->port);
    }

    public function stop(): void
    {
        if (! $this->process instanceof Process) {
            return;
        }

        $this->input?->close();
        $this->process->stop(2.0);
        $this->process = null;

        AlreadyStartedPlaywrightServer::markAsStopped();
    }

    public function url(): string
    {
        if (! $this->isRunning()) {
            throw new RuntimeException('The Playwright server is not running.');
        }

        return sprintf('%s:%d', $this->host, $this->port);
    }

    private function isRunning(): bool
    {
        return $this->process instanceof Process && $this->process->isRunning();
    }
}
