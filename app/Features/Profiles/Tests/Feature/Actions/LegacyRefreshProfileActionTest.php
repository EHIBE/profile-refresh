<?php

declare(strict_types=1);

use App\Features\Profiles\Actions\LegacyRefreshProfileAction;
use App\Features\Profiles\DTOs\RefreshProfileData;
use App\Features\Profiles\Models\Profile;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Problems\ForbiddenException;
use App\Shared\Core\Problems\NotFoundException;
use Tests\Support\UpstreamResponses;

it('refuses every actor but the system', function (ActorData $actor): void {
    $profile = Profile::factory()->succeeded(121000, 11)->create();

    expect(fn () => app(LegacyRefreshProfileAction::class)->execute($actor, new RefreshProfileData($profile->id, UpstreamResponses::fixture('old_format_rev10.json'))))
        ->toThrow(ForbiddenException::class)
        ->and($profile->refresh()->likes)->toBe(121000);
})->with([
    'guest' => [ActorData::guest()],
    'user' => [ActorData::user(1)],
]);

it('answers not found for a missing profile', function (): void {
    expect(fn () => app(LegacyRefreshProfileAction::class)->execute(ActorData::system(), new RefreshProfileData(999999, UpstreamResponses::fixture('old_format_rev10.json'))))
        ->toThrow(NotFoundException::class);
});
