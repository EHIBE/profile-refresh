<?php

declare(strict_types=1);

arch('no debugging helpers are left in the application')
    ->expect(['dd', 'ddd', 'dump', 'var_dump', 'ray', 'die'])
    ->not->toBeUsed();

arch('environment values are only read inside config files')
    ->expect('env')
    ->not->toBeUsedIn(['App', 'Database', 'Tests']);

arch('application code declares strict types')
    ->expect('App')
    ->toUseStrictTypes();

arch('application code compares strictly')
    ->expect('App')
    ->toUseStrictEquality();

arch('application code has no suspicious characters')
    ->expect('App')
    ->not->toHaveSuspiciousCharacters();
