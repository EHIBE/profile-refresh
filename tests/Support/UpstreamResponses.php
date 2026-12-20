<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Features\Upstream\DTOs\UpstreamResponseData;
use App\Features\Upstream\Enums\TransportFailureEnum;

final class UpstreamResponses
{
    public static function fixture(string $file, int $status = 200): UpstreamResponseData
    {
        return self::body(UpstreamFixtures::body($file), $status);
    }

    public static function body(string $body, int $status = 200, ?int $retry_after_seconds = null): UpstreamResponseData
    {
        return new UpstreamResponseData($status, $retry_after_seconds, $body, strlen($body), false, 12, null);
    }

    public static function transportFailure(TransportFailureEnum $failure): UpstreamResponseData
    {
        return new UpstreamResponseData(null, null, '', 0, false, 3000, $failure);
    }
}
