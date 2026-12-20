<?php

declare(strict_types=1);

use App\Features\Upstream\Actions\ProbeUpstreamAction;
use App\Features\Upstream\DTOs\ProbeUpstreamData;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Problems\ForbiddenException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\Support\Console;
use Tests\Support\Thrown;
use Tests\Support\UpstreamFixtures;

beforeEach(function (): void {
    Http::preventStrayRequests();
});

it('prints the classification and never the body', function (): void {
    $body = UpstreamFixtures::body('missing_likes.json');
    Http::fake(['laravel.test/*' => Http::response($body)]);

    Console::pending('upstream:probe', ['username' => 'madison420ivy'])
        ->expectsOutputToContain('status 200')
        ->expectsOutputToContain('outcome malformed')
        ->expectsOutputToContain('failure likes_missing')
        ->expectsOutputToContain('bytes '.strlen($body))
        ->expectsOutputToContain('sha256 '.hash('sha256', $body))
        ->doesntExpectOutputToContain('Synthetic profile')
        ->assertSuccessful()
        ->run();
});

it('exits non-zero when the real adapter is disabled', function (): void {
    config(['upstream.driver' => 'onlyfans']);
    Http::fake();

    Console::pending('upstream:probe', ['username' => 'madison420ivy'])->assertFailed()->run();

    Http::assertNothingSent();
});

it('exits non-zero for an invalid username', function (): void {
    Http::fake();

    Console::pending('upstream:probe', ['username' => '../etc'])->assertFailed()->run();

    Http::assertNothingSent();
});

it('refuses user and guest actors', function (ActorData $actor): void {
    Http::fake();

    Thrown::by(function () use ($actor): void {
        app(ProbeUpstreamAction::class)->execute($actor, new ProbeUpstreamData('madison420ivy'));
    }, ForbiddenException::class);

    Http::assertNothingSent();
    expect(Artisan::output())->toBeEmpty();
})->with([
    'user' => [ActorData::user(1)],
    'guest' => [ActorData::guest()],
]);
