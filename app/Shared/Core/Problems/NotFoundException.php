<?php

declare(strict_types=1);

namespace App\Shared\Core\Problems;

final class NotFoundException extends ProblemException
{
    public static function for(string $record): self
    {
        return new self("The requested {$record} was not found.", ['record' => $record]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::NotFound;
    }
}
