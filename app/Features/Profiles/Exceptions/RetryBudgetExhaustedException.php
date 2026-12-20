<?php

declare(strict_types=1);

namespace App\Features\Profiles\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class RetryBudgetExhaustedException extends ProblemException
{
    public static function transient(): self
    {
        return new self('The refresh used its transient retry budget.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ServerError;
    }
}
