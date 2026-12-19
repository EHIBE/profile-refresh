<?php

declare(strict_types=1);

namespace Tests\Architecture;

use ReflectionClass;
use ReflectionMethod;

final class ClassRules
{
    /**
     * @return list<string>
     */
    public static function actions(): array
    {
        $violations = [];

        foreach (FeatureClasses::actions() as $class) {
            $reflection = new ReflectionClass($class);

            if ($reflection->isInterface() || $reflection->isEnum() || $reflection->isTrait()) {
                $violations[] = "{$class} is not a class and does not belong in Actions";

                continue;
            }

            if (! str_ends_with($class, 'Action')) {
                $violations[] = "{$class} must end in Action";
            }

            if (! $reflection->isFinal() || ! $reflection->isReadOnly()) {
                $violations[] = "{$class} must be final readonly";
            }

            if (self::publicMethodNames($reflection) !== ['execute']) {
                $violations[] = "{$class} must have exactly one public method, execute";
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    public static function engines(): array
    {
        $violations = [];

        foreach (FeatureClasses::engines() as $class) {
            $reflection = new ReflectionClass($class);

            if (! $reflection->isFinal() || ! $reflection->isReadOnly()) {
                $violations[] = "{$class} must be final readonly";
            }

            if (self::publicMethodNames($reflection) !== ['execute']) {
                $violations[] = "{$class} must have exactly one public method, execute";
            }
        }

        return $violations;
    }

    /**
     * @param  ReflectionClass<object>  $reflection
     * @return list<string>
     */
    private static function publicMethodNames(ReflectionClass $reflection): array
    {
        $names = [];

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isConstructor() || $method->getDeclaringClass()->getName() !== $reflection->getName()) {
                continue;
            }

            $names[] = $method->getName();
        }

        return $names;
    }
}
