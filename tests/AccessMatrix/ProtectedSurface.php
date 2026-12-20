<?php

declare(strict_types=1);

namespace Tests\AccessMatrix;

use App\Shared\Authorization\RequiresAbility;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use ReflectionClass;
use Symfony\Component\Finder\Finder;

final class ProtectedSurface
{
    private const array AUTH_MIDDLEWARE_PREFIXES = ['auth', 'can:', 'verified', 'password.confirm'];

    /**
     * @return list<string>
     */
    public static function abilities(string $directory, string $namespace): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $abilities = [];

        foreach (Finder::create()->files()->in($directory)->name('/^[A-Z][A-Za-z0-9]*\.php$/')->notPath('/(^|\/)Tests(\/|$)/') as $file) {
            $class = $namespace.'\\'.str_replace('/', '\\', substr($file->getRelativePathname(), 0, -4));

            if (! class_exists($class)) {
                continue;
            }

            foreach (new ReflectionClass($class)->getAttributes(RequiresAbility::class) as $attribute) {
                $abilities[] = $attribute->newInstance()->ability;
            }
        }

        sort($abilities);

        return array_values(array_unique($abilities));
    }

    /**
     * @return list<string>
     */
    public static function authenticatedRouteNames(): array
    {
        $names = [];

        foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
            $name = $route->getName();

            if ($name !== null && (self::requiresAuthentication($route) || str_starts_with($route->getControllerClass() ?? '', 'App\\Features\\'))) {
                $names[] = $name;
            }
        }

        sort($names);

        return array_values(array_unique($names));
    }

    /**
     * @param  list<string>  $required
     * @param  list<string>  $covered
     * @return list<string>
     */
    public static function missing(array $required, array $covered): array
    {
        return array_values(array_diff($required, $covered));
    }

    private static function requiresAuthentication(Route $route): bool
    {
        foreach ($route->gatherMiddleware() as $middleware) {
            if (! is_string($middleware)) {
                continue;
            }

            foreach (self::AUTH_MIDDLEWARE_PREFIXES as $prefix) {
                if (str_starts_with($middleware, $prefix)) {
                    return true;
                }
            }
        }

        return false;
    }
}
