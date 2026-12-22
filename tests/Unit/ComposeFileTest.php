<?php

declare(strict_types=1);

use Illuminate\Support\Arr;
use Symfony\Component\Yaml\Yaml;

it('binds published ports to localhost and hides Redis', function (): void {
    $compose = Arr::wrap(Yaml::parseFile(dirname(__DIR__, 2).'/compose.yaml'));

    $ports = collect(Arr::array($compose, 'services'))->pluck('ports')->flatten()->filter()->values()->all();

    expect($ports)->not->toBeEmpty()->each->toStartWith('127.0.0.1:')
        ->and(data_get($compose, 'services.redis'))->toBeArray()->not->toHaveKey('ports')
        ->and(data_get($compose, 'services.redis.command'))->toBeString()
        ->toContain('--requirepass');
});

it('gives the app containers the same database credentials as the mysql service', function (): void {
    $compose = Arr::wrap(Yaml::parseFile(dirname(__DIR__, 2).'/compose.yaml'));

    expect(data_get($compose, ['services', 'laravel.test', 'environment', 'DB_USERNAME']))->toBe(data_get($compose, 'services.mysql.environment.MYSQL_USER'))
        ->and(data_get($compose, 'services.horizon.environment.DB_PASSWORD'))->toBe(data_get($compose, 'services.mysql.environment.MYSQL_PASSWORD'))
        ->and(data_get($compose, 'services.init.environment.DB_DATABASE'))->toBe(data_get($compose, 'services.mysql.environment.MYSQL_DATABASE'));
});

it('sends every container job to the redis queue horizon works', function (string $service): void {
    $compose = Arr::wrap(Yaml::parseFile(dirname(__DIR__, 2).'/compose.yaml'));

    expect(data_get($compose, ['services', $service, 'environment', 'QUEUE_CONNECTION']))->toBe('redis');
})->with(['init', 'laravel.test', 'horizon', 'scheduler']);

it('serves the app with the container environment instead of the host .env', function (): void {
    $compose = Arr::wrap(Yaml::parseFile(dirname(__DIR__, 2).'/compose.yaml'));

    expect(data_get($compose, ['services', 'laravel.test', 'environment', 'SUPERVISOR_PHP_COMMAND']))->toBeString()->toContain('--no-reload')
        ->and(data_get($compose, ['services', 'laravel.test', 'environment', 'DB_PORT']))->toBe(3306);
});

it('builds the frontend without downloading fonts', function (): void {
    expect(file_get_contents(dirname(__DIR__, 2).'/vite.config.js'))->not->toContain('laravel-vite-plugin/fonts');
});

it('keeps installed packages off the slow host bind mount', function (string $volume): void {
    $compose = Arr::wrap(Yaml::parseFile(dirname(__DIR__, 2).'/compose.yaml'));

    expect(data_get($compose, 'services.init.volumes'))->toContain($volume)
        ->and(data_get($compose, ['services', 'laravel.test', 'volumes']))->toContain($volume);
})->with(['sail-node-modules:/var/www/html/node_modules', 'sail-vendor:/var/www/html/vendor']);

it('hands the log files to the worker user before a root command can create them', function (string $log): void {
    expect(file_get_contents(dirname(__DIR__, 2).'/docker/8.5/start-container'))->toMatch('#^chown sail .*/storage/logs/'.preg_quote($log, '#').'#m');
})->with(['laravel.log', 'refresh.log']);
