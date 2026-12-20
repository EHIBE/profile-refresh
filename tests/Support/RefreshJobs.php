<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Features\Profiles\Jobs\RefreshProfileJob;
use App\Features\Profiles\Models\Profile;
use App\Shared\Core\Clock;
use Illuminate\Queue\Jobs\FakeJob;
use LogicException;

final class RefreshJobs
{
    public static function for(Profile $profile, ?int $seed = 2026): RefreshProfileJob
    {
        return new RefreshProfileJob($profile->id, $profile->account_id, app(Clock::class)->now()->getTimestamp(), $seed);
    }

    public static function run(RefreshProfileJob $job): FakeJob
    {
        $job->withFakeQueueInteractions();
        app()->call([$job, 'handle']);

        return $job->job instanceof FakeJob ? $job->job : throw new LogicException('The job has no fake queue interactions.');
    }
}
