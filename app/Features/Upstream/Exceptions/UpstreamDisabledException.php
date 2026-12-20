<?php

declare(strict_types=1);

namespace App\Features\Upstream\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class UpstreamDisabledException extends ProblemException
{
    public static function disabled(): self
    {
        return new self('The real upstream adapter is disabled.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
