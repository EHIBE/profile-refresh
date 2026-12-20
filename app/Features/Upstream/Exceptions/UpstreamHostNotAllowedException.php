<?php

declare(strict_types=1);

namespace App\Features\Upstream\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class UpstreamHostNotAllowedException extends ProblemException
{
    public static function forBaseUrl(): self
    {
        return new self('The upstream base URL is not on the allowlist.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::RequestRejected;
    }
}
