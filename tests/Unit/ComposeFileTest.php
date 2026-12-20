<?php

declare(strict_types=1);

use Illuminate\Support\Arr;
use Illuminate\Support\Fluent;
use Symfony\Component\Yaml\Yaml;

it('binds published ports to localhost and hides Redis', function (): void {
    $compose = new Fluent(Arr::wrap(Yaml::parseFile(dirname(__DIR__, 2).'/compose.yaml')));

    $ports = $compose->collect('services')->pluck('ports')->flatten()->filter()->values()->all();

    expect($ports)->not->toBeEmpty()
        ->each->toStartWith('127.0.0.1:')
        ->and($compose->array('services.redis'))->not->toHaveKey('ports')
        ->and($compose->string('services.redis.command'))->toContain('--requirepass');
});
