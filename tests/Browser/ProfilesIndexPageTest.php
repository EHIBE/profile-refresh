<?php

declare(strict_types=1);

use App\Features\Profiles\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    Profile::factory()->succeeded(121000, 11)->createOne(['username' => 'madison420ivy', 'display_name' => 'Madison Ivy']);
    Profile::factory()->failing('upstream_timeout')->createOne(['username' => 'calm-demo-1', 'display_name' => '<img src=x onerror=alert(1)>']);
});

it('lists profiles with a text status and narrows them by search', function (string $device): void {
    $page = $device === 'mobile' ? visit('/profiles')->on()->mobile() : visit('/profiles')->on()->desktop();

    $page
        ->assertSee('madison420ivy')
        ->assertSeeIn('tbody tr:last-child', 'Failing')
        ->assertSee('<img src=x onerror=alert(1)>')
        ->fill('q', 'calm')
        ->press('Search')
        ->assertSee('calm-demo-1')
        ->assertDontSee('madison420ivy')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
})->with(['desktop' => 'desktop', 'mobile' => 'mobile']);
