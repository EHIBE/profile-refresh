<?php

declare(strict_types=1);

use App\Features\Profiles\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

pest()->use(RefreshDatabase::class);

it('starts a run from the trigger and updates the counters on poll', function (string $device): void {
    Queue::fake();

    $page = $device === 'mobile' ? visit('/workload')->on()->mobile() : visit('/workload')->on()->desktop();

    $page = $page
        ->assertSee('No run is active')
        ->fill('busy_jobs', '3')
        ->fill('calm_profiles', '2')
        ->press('Start run')
        ->assertSee('A run is in progress')
        ->assertSeeIn('[aria-live=polite] div:nth-child(2) dd', '5');

    Profile::query()->update(['refresh_pending_since' => null]);

    $page->wait(3)
        ->assertSeeIn('[aria-live=polite] div:nth-child(2) dd', '0')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
})->with(['desktop' => 'desktop', 'mobile' => 'mobile']);
