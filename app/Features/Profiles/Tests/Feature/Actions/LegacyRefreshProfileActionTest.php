<?php

declare(strict_types=1);

use App\Features\Profiles\Actions\LegacyRefreshProfileAction;
use App\Features\Profiles\DTOs\RefreshProfileData;
use App\Features\Profiles\Models\Profile;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Problems\ForbiddenException;
use App\Shared\Core\Problems\NotFoundException;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();
    Http::fake();
});

it('refuses every actor but the system', function (ActorData $actor): void {
    $profile = Profile::factory()->succeeded(121000, 11)->create();

    expect(fn () => app(LegacyRefreshProfileAction::class)->execute($actor, new RefreshProfileData($profile->id)))
        ->toThrow(ForbiddenException::class);

    Http::assertNothingSent();
    expect($profile->refresh()->likes)->toBe(121000);
})->with([
    'guest' => [ActorData::guest()],
    'user' => [ActorData::user(1)],
]);

it('answers not found for a missing profile without calling upstream', function (): void {
    expect(fn () => app(LegacyRefreshProfileAction::class)->execute(ActorData::system(), new RefreshProfileData(999999)))
        ->toThrow(NotFoundException::class);

    Http::assertNothingSent();
});
