<?php

declare(strict_types=1);

namespace Tests\AccessMatrix;

final readonly class MatrixRow
{
    /**
     * @param  list<string>  $allowed
     */
    private function __construct(
        public string $kind,
        public string $key,
        public array $allowed,
    ) {}

    /**
     * @param  list<string>  $allowed
     */
    public static function ability(string $ability, array $allowed): self
    {
        return new self('ability', $ability, $allowed);
    }

    /**
     * @param  list<string>  $allowed
     */
    public static function route(string $route_name, array $allowed): self
    {
        return new self('route', $route_name, $allowed);
    }
}
