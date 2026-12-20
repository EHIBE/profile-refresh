<?php

declare(strict_types=1);

use Tests\Support\Thrown;
use Tests\Support\UpstreamFixtures;

it('loads a fixture body byte for byte', function (): void {
    expect(UpstreamFixtures::body('empty_body.txt'))->toBeEmpty()
        ->and(strlen(UpstreamFixtures::body('oversized.json')))->toBe(65537)
        ->and(json_decode(UpstreamFixtures::body('new_format_rev11.json'), true, 16, JSON_THROW_ON_ERROR))->toHaveKey('profile.likes', 121000);
});

it('refuses an unknown fixture', function (): void {
    expect(Thrown::by(fn (): string => UpstreamFixtures::body('missing.json'), RuntimeException::class)->getMessage())
        ->toBe('Unknown upstream fixture missing.json.');
});
