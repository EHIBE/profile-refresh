<?php

declare(strict_types=1);

use App\Features\Profiles\Actions\RegisterProfileAction;
use App\Features\Profiles\DTOs\RegisterProfileData;
use App\Features\Profiles\Models\CustomerAccount;
use App\Features\Profiles\Models\Profile;
use App\Features\Upstream\Exceptions\InvalidUsernameException;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Problems\ForbiddenException;
use Tests\Support\Thrown;

it('registers the same username twice as one row', function (): void {
    $account = CustomerAccount::factory()->create();
    $action = app(RegisterProfileAction::class);

    $first = $action->execute(ActorData::system(), new RegisterProfileData($account->id, 'madison420ivy'));
    $second = $action->execute(ActorData::system(), new RegisterProfileData($account->id, 'madison420ivy'));

    expect($second->id)->toBe($first->id)
        ->and($first->username)->toBe('madison420ivy')
        ->and(Profile::query()->count())->toBe(1);
});

it('returns the existing row on a unique violation', function (): void {
    $existing = Profile::factory()->create(['username' => 'Madison420Ivy']);

    $profile = app(RegisterProfileAction::class)->execute(ActorData::system(), new RegisterProfileData($existing->account_id, 'madison420ivy'));

    expect($profile->id)->toBe($existing->id)
        ->and(Profile::query()->count())->toBe(1);
});

it('stores the username lowercased', function (): void {
    $account = CustomerAccount::factory()->create();

    expect(app(RegisterProfileAction::class)->execute(ActorData::system(), new RegisterProfileData($account->id, 'Calm-Demo-9'))->username)->toBe('calm-demo-9');
});

it('leaves no row for an invalid username', function (): void {
    $account = CustomerAccount::factory()->create();

    Thrown::by(fn (): mixed => app(RegisterProfileAction::class)->execute(ActorData::system(), new RegisterProfileData($account->id, 'a..b')), InvalidUsernameException::class);

    expect(Profile::query()->count())->toBe(0);
});

it('refuses user and guest actors', function (ActorData $actor): void {
    $account = CustomerAccount::factory()->create();

    Thrown::by(fn (): mixed => app(RegisterProfileAction::class)->execute($actor, new RegisterProfileData($account->id, 'madison420ivy')), ForbiddenException::class);

    expect(Profile::query()->count())->toBe(0);
})->with([
    'user' => [ActorData::user(1)],
    'guest' => [ActorData::guest()],
]);
