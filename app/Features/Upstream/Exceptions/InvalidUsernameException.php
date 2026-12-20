<?php

declare(strict_types=1);

namespace App\Features\Upstream\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidUsernameException extends ProblemException
{
    public static function rejected(): self
    {
        return new self('The username is not a valid upstream handle.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::RequestRejected;
    }
}
