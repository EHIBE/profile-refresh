<?php

declare(strict_types=1);

use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKindEnum;

it('describes a signed in user by id', function (): void {
    $actor = ActorData::user(42);

    expect($actor->id)->toBe(42)
        ->and($actor->kind)->toBe(ActorKindEnum::User)
        ->and($actor->isSystem())->toBeFalse();
});

it('describes the system actor for console and queued work', function (): void {
    $actor = ActorData::system();

    expect($actor->id)->toBeNull()
        ->and($actor->kind)->toBe(ActorKindEnum::System)
        ->and($actor->isSystem())->toBeTrue();
});

it('keeps guest and system apart', function (): void {
    $guest = ActorData::guest();

    expect($guest->kind)->toBe(ActorKindEnum::Guest)
        ->and($guest->isSystem())->toBeFalse()
        ->and($guest)->not->toEqual(ActorData::system());
});
