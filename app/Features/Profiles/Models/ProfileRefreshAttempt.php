<?php

declare(strict_types=1);

namespace App\Features\Profiles\Models;

use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use Carbon\CarbonImmutable;
use Database\Factories\ProfileRefreshAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $profile_id
 * @property int $account_id
 * @property string|null $job_uuid
 * @property int $attempt
 * @property RefreshOutcomeEnum $outcome
 * @property int|null $http_status
 * @property int|null $revision_seen
 * @property string|null $payload_sha256
 * @property int|null $payload_bytes
 * @property string|null $payload_excerpt
 * @property int $duration_ms
 * @property int $peak_memory_bytes
 * @property CarbonImmutable $created_at
 * @property-read Profile $profile
 *
 * @method static \Database\Factories\ProfileRefreshAttemptFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt whereAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt whereAttempt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt whereDurationMs($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt whereHttpStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt whereJobUuid($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt whereOutcome($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt wherePayloadBytes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt wherePayloadExcerpt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt wherePayloadSha256($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt wherePeakMemoryBytes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt whereProfileId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfileRefreshAttempt whereRevisionSeen($value)
 *
 * @mixin \Eloquent
 */
#[Fillable([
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
])]
final class ProfileRefreshAttempt extends Model
{
    /** @use HasFactory<ProfileRefreshAttemptFactory> */
    use HasFactory;

    public const null UPDATED_AT = null;

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempt' => 'integer',
            'outcome' => RefreshOutcomeEnum::class,
            'http_status' => 'integer',
            'revision_seen' => 'integer',
            'payload_bytes' => 'integer',
            'duration_ms' => 'integer',
            'peak_memory_bytes' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }
}
