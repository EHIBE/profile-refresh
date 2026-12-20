<?php

declare(strict_types=1);

namespace Tests\Architecture;

final class FeatureMap
{
    private const array DEPENDENCIES = [
        'Accounts' => [],
        'Home' => [],
        'Upstream' => [],
        'Profiles' => ['Upstream'],
        'Workload' => ['Profiles'],
    ];

    private const array INTERNAL_NAMESPACES = ['Http', 'Api', 'Listeners', 'Models', 'Policies', 'Providers'];

    private const array PUBLIC_NAMESPACES = ['Actions', 'Contracts', 'DTOs', 'Enums', 'Events', 'Exceptions'];

    /**
     * @return list<string>
     */
    public static function features(): array
    {
        return array_keys(self::DEPENDENCIES);
    }

    /**
     * @return list<string>
     */
    public static function allowedDependencies(string $feature): array
    {
        return self::DEPENDENCIES[$feature] ?? [];
    }

    /**
     * @return list<string>
     */
    public static function forbiddenNamespaces(string $feature): array
    {
        $forbidden = [];

        foreach (self::features() as $other) {
            if ($other === $feature) {
                continue;
            }

            $sub_namespaces = in_array($other, self::allowedDependencies($feature), true)
                ? self::INTERNAL_NAMESPACES
                : [...self::INTERNAL_NAMESPACES, ...self::PUBLIC_NAMESPACES];

            foreach ($sub_namespaces as $sub_namespace) {
                $forbidden[] = 'App\\Features\\'.$other.'\\'.$sub_namespace;
            }
        }

        return $forbidden;
    }
}
