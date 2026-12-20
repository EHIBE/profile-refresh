<?php

declare(strict_types=1);

use Tests\Support\WindowsPlaywrightServer;

it('leaves the plugin server alone outside Windows', function (string $operating_system): void {
    expect(WindowsPlaywrightServer::install($operating_system))->toBeFalse();
})->with(['linux' => 'Linux', 'mac' => 'Darwin']);

it('refuses a url before the server starts', function (): void {
    new WindowsPlaywrightServer(__DIR__, '127.0.0.1', 9)->url();
})->throws(RuntimeException::class, 'The Playwright server is not running.');

it('stops quietly when it never started', function (): void {
    $server = new WindowsPlaywrightServer(__DIR__, '127.0.0.1', 9);

    $server->stop();

    expect(fn (): string => $server->url())->toThrow(RuntimeException::class);
});
