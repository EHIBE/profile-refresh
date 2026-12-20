<?php

declare(strict_types=1);

use App\Features\Profiles\DTOs\ProfileListInput;
use App\Features\Profiles\DTOs\ProfileListItemData;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\Queries\ProfileListQuery;
use App\Shared\Core\Clock;
use Tests\Support\FrozenClock;

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    Profile::factory()->succeeded(121000, 11)->create(['username' => 'madison420ivy', 'display_name' => 'Madison Ivy']);
    Profile::factory()->succeeded(555, 1)->create(['username' => 'calm-demo-1', 'display_name' => 'Ivy League']);
});

it('indexes username and display name only', function (): void {
    expect(array_keys(new Profile()->forceFill(['username' => 'a', 'display_name' => 'b', 'likes' => 1])->toSearchableArray()))->toBe(['username', 'display_name']);
});

it('searches username and display name', function (string $q, array $usernames): void {
    $page = app(ProfileListQuery::class)->page(new ProfileListInput($q, 1));

    expect(array_map(fn (ProfileListItemData $item): string => $item->username, $page->items))->toBe($usernames);
})->with([
    'username' => ['madison', ['madison420ivy']],
    'display name' => ['Ivy', ['madison420ivy', 'calm-demo-1']],
    'likes value' => ['121000', []],
]);
