<?php

declare(strict_types=1);

use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

it('shows the attempt timeline newest first with outcome labels', function (string $device): void {
    $profile = Profile::factory()->succeeded(121000, 11)->createOne(['username' => 'madison420ivy', 'details' => ['about' => 'Synthetic bio.', 'posts_count' => 4410, 'subscribe_price' => 0]]);
    ProfileRefreshAttempt::factory()->for($profile, 'profile')->outcome(RefreshOutcomeEnum::RateLimited)->createOne(['http_status' => 429, 'created_at' => now()->subMinute()]);
    ProfileRefreshAttempt::factory()->for($profile, 'profile')->outcome(RefreshOutcomeEnum::Success)->createOne(['http_status' => 200, 'created_at' => now()]);

    $page = $device === 'mobile' ? visit('/profiles/'.$profile->id)->on()->mobile() : visit('/profiles/'.$profile->id)->on()->desktop();

    $page
        ->assertSee('madison420ivy')
        ->assertSee('Synthetic bio.')
        ->assertSee('4,410')
        ->assertSee('Free')
        ->assertSeeIn('tbody tr:first-child', 'Success')
        ->assertSeeIn('tbody tr:last-child', 'Rate limited')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
})->with(['desktop' => 'desktop', 'mobile' => 'mobile']);
