<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\WindowsPlaywrightServer;
use Tests\TestCase;

require_once __DIR__.'/Support/Expectations.php';

WindowsPlaywrightServer::install();

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'AccessMatrix', '../app/Features/*/Tests/Feature');

pest()->extend(TestCase::class)
    ->in('Browser');
