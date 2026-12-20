<?php

declare(strict_types=1);

namespace Tests\AccessMatrix;

final class AccessMatrix
{
    public const array ACTORS = ['guest', 'user', 'system'];

    /**
     * @return list<MatrixRow>
     */
    public static function rows(): array
    {
        return [
            MatrixRow::ability('profiles.manage', ['system']),
            MatrixRow::ability('profiles.refresh', ['system']),
            MatrixRow::ability('upstream.probe', ['system']),
            MatrixRow::ability('workload.fake', ['guest', 'system']),
            MatrixRow::ability('workload.run', ['guest', 'system']),
            MatrixRow::ability('workload.view', ['guest', 'system']),
            MatrixRow::ability('profiles.view', ['guest', 'system']),
            MatrixRow::route('home.page.show', ['guest', 'user', 'system']),
            MatrixRow::route('profiles.profile.index', ['guest', 'system']),
            MatrixRow::route('profiles.profile.show', ['guest', 'system']),
            MatrixRow::route('workload.run.show', ['guest', 'system']),
            MatrixRow::route('workload.run.store', ['guest', 'system']),
            MatrixRow::route('workload.fake-profile.show', ['guest', 'system']),
        ];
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
