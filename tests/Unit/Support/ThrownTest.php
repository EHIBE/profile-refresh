<?php

declare(strict_types=1);

use Tests\Support\Thrown;

it('returns the exception the attempt threw', function (): void {
    $thrown = Thrown::by(fn (): never => throw new InvalidArgumentException('bad input'), InvalidArgumentException::class);

    expect($thrown->getMessage())->toBe('bad input');
});

it('rethrows an exception of another type', function (): void {
    expect(fn (): Throwable => Thrown::by(fn (): never => throw new RuntimeException('other'), InvalidArgumentException::class))
        ->toThrow(RuntimeException::class, 'other');
});

it('fails when nothing is thrown', function (): void {
    expect(fn (): Throwable => Thrown::by(fn (): null => null, InvalidArgumentException::class))
        ->toThrow(LogicException::class, 'Expected InvalidArgumentException but nothing was thrown.');
});
