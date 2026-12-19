<?php

declare(strict_types=1);

use Pest\Arch\Expectations\Targeted;
use Pest\Arch\SingleArchExpectation;
use Pest\Arch\Support\FileLineFinder;
use PHPUnit\Architecture\Elements\ObjectDescription;

expect()->extend('toOnlyHaveConstructorDependencies', fn (): SingleArchExpectation => Targeted::make(
    $this,
    fn (ObjectDescription $object): bool => ! isset($object->reflectionClass)
        || array_all(
            $object->reflectionClass->getProperties(),
            fn (ReflectionProperty $property): bool => $property->isPromoted() && $property->isReadOnly(),
        ),
    'to only have readonly constructor-promoted properties',
    FileLineFinder::where(fn (string $line): bool => str_contains($line, 'class')),
));
