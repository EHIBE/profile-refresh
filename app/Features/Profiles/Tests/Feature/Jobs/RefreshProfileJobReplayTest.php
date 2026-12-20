<?php

declare(strict_types=1);

use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use App\Shared\Core\Clock;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Support\Facades\Http;
use Tests\Support\FrozenClock;
use Tests\Support\RefreshJobs;
use Tests\Support\UpstreamFixtures;

it('changes nothing when a committed job runs again', function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    Http::fake(['laravel.test/*' => fn (): PromiseInterface => Http::response(UpstreamFixtures::body('new_format_rev11.json'))]);
    $profile = Profile::factory()->succeeded(120000, 10)->pending()->create(['username' => 'madison420ivy']);

    RefreshJobs::run(RefreshJobs::for($profile));
    RefreshJobs::run(RefreshJobs::for($profile));
    $profile->refresh();

    expect(Profile::query()->count())->toBe(1)
        ->and($profile->likes)->toBe(121000)
        ->and($profile->revision)->toBe(11)
        ->and(ProfileRefreshAttempt::query()->orderBy('id')->pluck('outcome')->all())->toBe([RefreshOutcomeEnum::Success, RefreshOutcomeEnum::Duplicate]);
});
