<?php

declare(strict_types=1);

arch('no debugging helpers are left in the application')
    ->expect(['dd', 'ddd', 'dump', 'var_dump', 'ray', 'die'])
    ->not->toBeUsed();
