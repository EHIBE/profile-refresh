<?php

declare(strict_types=1);

namespace App\Features\Profiles\Actions\Engines;

use App\Features\Profiles\DTOs\RefreshIntervalInput;
use App\Features\Profiles\DTOs\RefreshIntervalResult;

final readonly class RefreshIntervalEngine
{
    private const int POPULAR_LIKES = 100000;

    private const int POPULAR_INTERVAL_SECONDS = 86400;

    private const int DEFAULT_INTERVAL_SECONDS = 259200;

    /**
     * Pick the refresh interval from likes: strictly above 100000 refreshes daily, everything else every 72 hours.
     */
    public function execute(RefreshIntervalInput $input): RefreshIntervalResult
    {
        if ($input->likes === null || $input->last_succeeded_epoch === null) {
            return new RefreshIntervalResult(0, null);
        }

        $interval_seconds = $input->likes > self::POPULAR_LIKES ? self::POPULAR_INTERVAL_SECONDS : self::DEFAULT_INTERVAL_SECONDS;

        return new RefreshIntervalResult($interval_seconds, $input->last_succeeded_epoch + $interval_seconds);
    }
}
