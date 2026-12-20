<?php

declare(strict_types=1);

namespace App\Features\Workload\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class WorkloadDisabledException extends ProblemException
{
    public static function disabled(): self
    {
        return new self('The workload runs only in local or testing against the fake upstream.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
