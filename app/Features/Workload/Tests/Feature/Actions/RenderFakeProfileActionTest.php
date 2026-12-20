<?php

declare(strict_types=1);

use App\Features\Workload\Actions\RenderFakeProfileAction;
use App\Features\Workload\DTOs\FakeProfileResponseData;
use App\Features\Workload\DTOs\FakeScenarioData;
use App\Features\Workload\DTOs\RenderFakeProfileData;
use App\Features\Workload\Enums\PayloadFormatEnum;
use App\Features\Workload\Support\FakeScenarioStore;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Clock;
use App\Shared\Core\Problems\ForbiddenException;
use App\Shared\Core\Problems\NotFoundException;
use Tests\Support\Environment;
use Tests\Support\FrozenClock;
use Tests\Support\UpstreamFixtures;

beforeEach(function (): void {
    $clock = FrozenClock::at('2026-12-20 10:00:00');
    app()->instance(Clock::class, $clock);
    app(FakeScenarioStore::class)->put(new FakeScenarioData(7, $clock->now()->getTimestamp() + 60, 0, 0, 2026, PayloadFormatEnum::New));
});

afterEach(function (): void {
    Environment::use('testing');
});

function renderFake(string $username, ?ActorData $actor = null): FakeProfileResponseData
{
    return app(RenderFakeProfileAction::class)->execute($actor ?? ActorData::guest(), new RenderFakeProfileData($username));
}

it('counts the revision per run username', function (): void {
    $first = json_decode(renderFake('calm-r7-1')->body, true, 16, JSON_THROW_ON_ERROR);
    $second = json_decode(renderFake('calm-r7-1')->body, true, 16, JSON_THROW_ON_ERROR);

    expect($first)->toMatchArray(['revision' => 1])
        ->and($second)->toMatchArray(['revision' => 2])
        ->and(data_get($second, 'profile.likes'))->toBe(data_get($first, 'profile.likes'));
});

it('rate limits the busy run usernames until the window ends', function (): void {
    $clock = FrozenClock::at('2026-12-20 10:00:00');
    app()->instance(Clock::class, $clock);
    $limited = renderFake('busy-r7-1');

    $clock->advanceSeconds(60);

    expect($limited->status)->toBe(429)
        ->and($limited->headers)->toMatchArray(['Retry-After' => '60'])
        ->and(renderFake('busy-r7-1')->status)->toBe(200);
});

it('serves the showcase and demo profiles with or without a run', function (): void {
    expect(renderFake('madison420ivy')->body)->toBe(UpstreamFixtures::body('new_format_rev11.json'))
        ->and(json_decode(renderFake('busy-demo-2')->body, true, 16, JSON_THROW_ON_ERROR))->toMatchArray(['revision' => 1]);
});

it('answers not found for another run id', function (): void {
    expect(fn (): mixed => renderFake('calm-r8-1'))->toThrow(NotFoundException::class);
});

it('refuses a signed in user and every non local environment', function (?string $environment, ActorData $actor): void {
    if ($environment !== null) {
        Environment::use($environment);
    }

    expect(fn (): mixed => renderFake('madison420ivy', $actor))->toThrow(ForbiddenException::class);
})->with([
    'user in testing' => [null, ActorData::user(1)],
    'guest in production' => ['production', ActorData::guest()],
    'system in staging' => ['staging', ActorData::system()],
    'guest with an empty env' => ['', ActorData::guest()],
]);

it('serves the run when the redis store returns the active run id as a string', function (): void {
    cache()->forever('workload:fake:active', '7');

    expect(renderFake('calm-r7-1')->status)->toBe(200);

    app(FakeScenarioStore::class)->clear(7);

    expect(app(FakeScenarioStore::class)->active())->toBeNull();
});
