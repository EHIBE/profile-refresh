<?php

declare(strict_types=1);

use App\Features\Profiles\Models\CustomerAccount;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use Tests\TestCase;

pest()->extend(TestCase::class);

it('allows only the documented mass assignment', function (): void {
    expect(new CustomerAccount()->getFillable())->toBe(['name', 'is_heavy'])
        ->and(new Profile()->getFillable())->toBe(['account_id', 'username', 'display_name'])
        ->and(new ProfileRefreshAttempt()->getFillable())->toBe([
            'profile_id',
            'account_id',
            'job_uuid',
            'attempt',
            'outcome',
            'http_status',
            'revision_seen',
            'payload_sha256',
            'payload_bytes',
            'payload_excerpt',
            'duration_ms',
            'peak_memory_bytes',
            'created_at',
        ]);
});
