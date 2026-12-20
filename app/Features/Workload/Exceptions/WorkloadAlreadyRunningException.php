<?php

declare(strict_types=1);

namespace App\Features\Workload\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class WorkloadAlreadyRunningException extends ProblemException
{
    public static function running(): self
    {
        return new self('A workload run is already active.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::RequestRejected;
    }
}
