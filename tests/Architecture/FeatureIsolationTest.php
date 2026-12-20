<?php

declare(strict_types=1);

use Tests\Architecture\FeatureMap;

foreach (FeatureMap::features() as $feature) {
    arch("{$feature} only depends on the features the map allows")
        ->expect('App\\Features\\'.$feature)
        ->not->toUse(FeatureMap::forbiddenNamespaces($feature));
}

arch('shared code never depends on a feature')
    ->expect('App\\Shared')
    ->not->toUse('App\\Features');

it('maps every feature folder', function (): void {
    $folders = glob(dirname(__DIR__, 2).'/app/Features/*', GLOB_ONLYDIR);

    $feature_names = $folders === false ? [] : array_map(basename(...), $folders);

    expect(FeatureMap::features())->toEqualCanonicalizing($feature_names);
});

it('forbids internals and unlisted public namespaces of other features', function (): void {
    expect(FeatureMap::forbiddenNamespaces('Home'))
        ->toContain('App\\Features\\Accounts\\Models', 'App\\Features\\Accounts\\Actions')
        ->not->toContain('App\\Features\\Home\\Models');
});

it('allows only the documented feature edges', function (): void {
    expect(FeatureMap::allowedDependencies('Upstream'))->toBeEmpty()
        ->and(FeatureMap::allowedDependencies('Profiles'))->toBe(['Upstream'])
        ->and(FeatureMap::allowedDependencies('Workload'))->toBe(['Profiles']);
});
