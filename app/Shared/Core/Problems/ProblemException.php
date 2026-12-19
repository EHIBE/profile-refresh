<?php

declare(strict_types=1);

namespace App\Shared\Core\Problems;

use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

abstract class ProblemException extends RuntimeException implements HttpExceptionInterface
{
    /**
     * @param  array<string, string|int|bool>  $extensions
     */
    final protected function __construct(
        string $detail,
        private readonly array $extensions = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($detail, 0, $previous);
    }

    abstract public function problemType(): ProblemType;

    /**
     * @return array<string, string|int|bool>
     */
    public function problemExtensions(): array
    {
        return $this->extensions;
    }

    public function getStatusCode(): int
    {
        return $this->problemType()->status();
    }

    /**
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        return [];
    }
}
