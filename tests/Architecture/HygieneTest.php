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

$engines_folders = glob(dirname(__DIR__, 2).'/app/Features/*/Actions/Engines', GLOB_ONLYDIR);

foreach ($engines_folders === false ? [] : $engines_folders as $engines_folder) {
    $feature = basename(dirname($engines_folder, 2));
    arch("{$feature} engines use no database, clock, framework helpers or randomness")
        ->expect('App\\Features\\'.$feature.'\\Actions\\Engines')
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
}

it('allows only the documented mass assignment in features', function (): void {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/app/Features', FilesystemIterator::SKIP_DOTS));
    $offenders = [];

    foreach ($files as $file) {
        if (! $file instanceof SplFileInfo || $file->getExtension() !== 'php' || str_contains($file->getPathname(), DIRECTORY_SEPARATOR.'Tests'.DIRECTORY_SEPARATOR)) {
            continue;
        }

        $code = (string) file_get_contents($file->getPathname());

        if (preg_match('/\$guarded\b|unguard\s*\(|->all\(\)/', $code) === 1) {
            $offenders[] = $file->getPathname();
        }
    }

    expect($offenders)->toBeEmpty();
});
