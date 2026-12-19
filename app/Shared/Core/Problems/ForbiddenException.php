<?php

declare(strict_types=1);

namespace App\Shared\Core\Problems;

final class ForbiddenException extends ProblemException
{
    public static function denied(): self
    {
        return new self('This action is not allowed.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
