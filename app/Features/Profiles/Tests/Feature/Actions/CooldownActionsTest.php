<?php

declare(strict_types=1);

use App\Features\Profiles\Actions\CooldownAccountAction;
use App\Features\Profiles\Actions\RecordCooldownSkipAction;
use App\Features\Profiles\DTOs\CooldownAccountData;
use App\Features\Profiles\DTOs\RecordCooldownSkipData;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Problems\ForbiddenException;
use Illuminate\Support\Facades\Cache;
use Tests\Support\Thrown;

it('refuses to cool an account for a refused actor', function (ActorData $actor): void {
    Thrown::by(function () use ($actor): void {
        app(CooldownAccountAction::class)->execute($actor, new CooldownAccountData(7, 600));
    }, ForbiddenException::class);

    expect(Cache::get('upstream:cooldown:7'))->toBeNull();
})->with([
    'user' => [ActorData::user(1)],
    'guest' => [ActorData::guest()],
]);

it('refuses to record a skip for a refused actor', function (ActorData $actor): void {
    $profile = Profile::factory()->create();

    Thrown::by(function () use ($actor, $profile): void {
        app(RecordCooldownSkipAction::class)->execute($actor, new RecordCooldownSkipData($profile->id, null, 1));
    }, ForbiddenException::class);

    expect(ProfileRefreshAttempt::query()->count())->toBe(0);
})->with([
    'user' => [ActorData::user(1)],
    'guest' => [ActorData::guest()],
]);
