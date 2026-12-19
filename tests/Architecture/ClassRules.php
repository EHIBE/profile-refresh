<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;
use ReflectionClass;
use ReflectionMethod;

final class ClassRules
{
    private const array FORBIDDEN_GLOBAL_FOLDERS = ['Models', 'Http/Controllers', 'Services', 'Repositories', 'Actions', 'Jobs', 'Policies'];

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
     * @return list<string>
     */
    public static function controllers(): array
    {
        $violations = [];

        foreach ([...FeatureClasses::in('Http/Controllers'), ...FeatureClasses::in('Api/Controllers')] as $class) {
            $reflection = new ReflectionClass($class);

            if (! $reflection->isFinal()) {
                $violations[] = "{$class} must be final";
            }

            if (self::publicMethodNames($reflection) !== ['__invoke']) {
                $violations[] = "{$class} must be invokable and expose no other public method";
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    public static function events(): array
    {
        $violations = [];

        foreach (FeatureClasses::in('Events') as $class) {
            $reflection = new ReflectionClass($class);

            if ($reflection->isInterface() || $reflection->isEnum() || $reflection->isTrait()) {
                continue;
            }

            if (! $reflection->implementsInterface(ShouldDispatchAfterCommit::class)) {
                $violations[] = "{$class} must implement ShouldDispatchAfterCommit";
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    public static function listeners(): array
    {
        $violations = [];

        foreach (FeatureClasses::in('Listeners') as $class) {
            if (! new ReflectionClass($class)->implementsInterface(ShouldQueue::class)) {
                $violations[] = "{$class} must implement ShouldQueue";
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    public static function jobs(): array
    {
        $violations = [];

        foreach (FeatureClasses::in('Jobs') as $class) {
            if (! str_ends_with($class, 'Job')) {
                $violations[] = "{$class} must end in Job";
            }

            if (! new ReflectionClass($class)->implementsInterface(ShouldQueue::class)) {
                $violations[] = "{$class} must implement ShouldQueue";
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    public static function dataTransferObjects(): array
    {
        $violations = [];

        foreach (FeatureClasses::in('DTOs') as $class) {
            $reflection = new ReflectionClass($class);

            if (! $reflection->isFinal() || ! $reflection->isReadOnly()) {
                $violations[] = "{$class} must be final readonly";
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    public static function finalClasses(): array
    {
        $violations = [];

        foreach (FeatureClasses::everyAppClass() as $class) {
            $reflection = new ReflectionClass($class);

            if ($reflection->isInterface() || $reflection->isEnum() || $reflection->isTrait() || $reflection->isAbstract()) {
                continue;
            }

            if (! $reflection->isFinal()) {
                $violations[] = "{$class} must be final";
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    public static function unregisteredProviders(): array
    {
        $registered = require dirname(__DIR__, 2).'/bootstrap/providers.php';

        if (! is_array($registered)) {
            return ['bootstrap/providers.php must return a list of providers'];
        }

        $violations = [];

        foreach (FeatureClasses::in('Providers') as $class) {
            if (! in_array($class, $registered, true)) {
                $violations[] = "{$class} is not listed in bootstrap/providers.php";
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    public static function forbiddenGlobalFolders(): array
    {
        $root = dirname(__DIR__, 2);
        $violations = [];

        foreach (self::FORBIDDEN_GLOBAL_FOLDERS as $folder) {
            $files = glob($root.'/app/'.$folder.'/*.php');

            if ($files !== false && $files !== []) {
                $violations[] = "app/{$folder} must not hold code: ".implode(', ', array_map(basename(...), $files));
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
