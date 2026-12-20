<?php

declare(strict_types=1);

use App\Features\Workload\Actions\Engines\FakeProfileEngine;
use App\Features\Workload\DTOs\FakeProfileInput;
use App\Features\Workload\Enums\PayloadFormatEnum;
use Tests\Support\UpstreamFixtures;

it('builds the same payload for the same seed', function (int $seed): void {
    $input = new FakeProfileInput('calm-r1-1', $seed, 1, PayloadFormatEnum::New, 50, 150);

    $first = new FakeProfileEngine()->execute($input);
    $other_seed = new FakeProfileEngine()->execute(new FakeProfileInput('calm-r1-1', $seed + 1, 1, PayloadFormatEnum::New, 50, 150));

    expect(new FakeProfileEngine()->execute($input))->toEqual($first)
        ->and($other_seed->likes)->not->toBe($first->likes)
        ->and($first->likes)->toBeGreaterThanOrEqual(0)->toBeLessThan(300000)
        ->and($first->latency_ms)->toBeGreaterThanOrEqual(50)->toBeLessThanOrEqual(150)
        ->and(json_decode($first->body, true, 16, JSON_THROW_ON_ERROR))->toMatchArray(['revision' => 1])
        ->toHaveKey('profile.likes', $first->likes)
        ->toHaveKey('profile.username', 'calm-r1-1');
})->with([
    'seed 2026' => 2026,
    'seed 0' => 0,
    'largest seed' => 4294967295,
]);

it('renders the madison420ivy fixtures byte for byte', function (): void {
    $engine = new FakeProfileEngine;

    expect($engine->execute(new FakeProfileInput('madison420ivy', 2026, 11, PayloadFormatEnum::New, 0, 0, 121000, 'Madison Ivy'))->body)
        ->toBe(UpstreamFixtures::body('new_format_rev11.json'))
        ->and($engine->execute(new FakeProfileInput('madison420ivy', 2026, 10, PayloadFormatEnum::Old, 0, 0, 120000, 'Madison Ivy'))->body)
        ->toBe(UpstreamFixtures::body('old_format_rev10.json'));
});
