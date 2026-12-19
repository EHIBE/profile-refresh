<?php

declare(strict_types=1);
use App\Shared\Core\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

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

arch('pure engines use no database, clock, framework helpers or randomness')
    ->expect('App\\Features\\*\\Actions\\Engines')
    ->not->toUse([
        'Illuminate\\Support\\Facades',
        'Illuminate\\Database',
        Str::class,
        Illuminate\Support\Carbon::class,
        Carbon\Carbon::class,
        CarbonImmutable::class,
        Clock::class,
        'now',
        'today',
        'time',
        'microtime',
        'hrtime',
        'date',
        'rand',
        'mt_rand',
        'random_int',
        'random_bytes',
        'shuffle',
        'array_rand',
        'str_shuffle',
        'uniqid',
        'app',
        'resolve',
        'config',
    ]);
