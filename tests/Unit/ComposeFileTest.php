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
