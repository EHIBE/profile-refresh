<?php

declare(strict_types=1);

use App\Features\Profiles\Models\CustomerAccount;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use Illuminate\Database\Eloquent\Model;
use Tests\TestCase;

pest()->extend(TestCase::class);

it('allows only the documented mass assignment', /**
 * @param  class-string<Model>  $model
 * @param  list<string>  $fillable
 */ function (string $model, array $fillable): void {
    expect(new $model()->getFillable())->toBe($fillable);
})->with([
    'customer account' => [CustomerAccount::class, ['name', 'is_heavy']],
    'profile' => [Profile::class, ['account_id', 'username', 'display_name']],
    'refresh attempt' => [ProfileRefreshAttempt::class, [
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
    ]],
]);
