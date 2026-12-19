<?php

declare(strict_types=1);

namespace Tests\AccessMatrix;

final class AccessMatrix
{
    public const array ACTORS = ['guest', 'user'];

    /**
     * @return list<MatrixRow>
     */
    public static function rows(): array
    {
        return [];
    }

    /**
     * @return list<string>
     */
    public static function abilities(): array
    {
        return self::keysOf('ability');
    }

    /**
     * @return list<string>
     */
    public static function routes(): array
    {
        return self::keysOf('route');
    }

    /**
     * @return list<string>
     */
    private static function keysOf(string $kind): array
    {
        return array_values(array_map(
            fn (MatrixRow $row): string => $row->key,
            array_filter(self::rows(), fn (MatrixRow $row): bool => $row->kind === $kind),
        ));
    }
}
