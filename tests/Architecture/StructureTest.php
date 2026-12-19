<?php

declare(strict_types=1);

use Tests\Architecture\ClassRules;

it('keeps every action final readonly, named Action, with one public execute method', function (): void {
    expect(ClassRules::actions())->toBe([]);
});
