<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

it('renders upstream text only as React text children', function (string $pattern): void {
    $offenders = [];

    foreach (Finder::create()->files()->in(dirname(__DIR__, 2).'/resources/js')->name(['*.ts', '*.tsx']) as $file) {
        if (str_contains($file->getContents(), $pattern)) {
            $offenders[] = $file->getRelativePathname();
        }
    }

    expect($offenders)->toBeEmpty();
})->with([
    'raw html' => 'dangerouslySetInnerHTML',
    'inline style blocked by the csp' => 'style={',
    'dynamic code' => 'eval(',
]);
