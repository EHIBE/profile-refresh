<?php

declare(strict_types=1);

namespace App\Features\Profiles\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Scout\Searchable;

/**
 * @property int $id
 * @property int $account_id
 * @property string $username
 * @property string|null $display_name
 * @property array<string, bool|float|int|string>|null $details
 * @property int|null $likes
 * @property int|null $revision
 * @property CarbonImmutable|null $last_attempted_at
 * @property CarbonImmutable|null $last_succeeded_at
 * @property CarbonImmutable|null $last_failed_at
 * @property string|null $last_failure_code
 * @property string|null $last_failure_detail
 * @property int $consecutive_failures
 * @property CarbonImmutable|null $next_refresh_due_at
 * @property CarbonImmutable|null $refresh_pending_since
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read CustomerAccount $account
 * @property-read Collection<int, ProfileRefreshAttempt> $attempts
 * @property-read int|null $attempts_count
 *
 * @method static \Database\Factories\ProfileFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereConsecutiveFailures($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereDetails($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereDisplayName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereLastAttemptedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereLastFailedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereLastFailureCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereLastFailureDetail($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereLastSucceededAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereLikes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereNextRefreshDueAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereRefreshPendingSince($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereRevision($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Profile whereUsername($value)
 *
 * @mixin \Eloquent
 */
#[Fillable(['account_id', 'username', 'display_name'])]
final class Profile extends Model
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory;

    use Searchable;

    /**
     * @return array{username: string, display_name: string|null}
     */
    public function toSearchableArray(): array
    {
        return [
            'username' => $this->username,
            'display_name' => $this->display_name,
        ];
    }

    /**
     * @return BelongsTo<CustomerAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(CustomerAccount::class, 'account_id');
    }

    /**
     * @return HasMany<ProfileRefreshAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(ProfileRefreshAttempt::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'details' => 'array',
            'likes' => 'integer',
            'revision' => 'integer',
            'consecutive_failures' => 'integer',
            'last_attempted_at' => 'immutable_datetime',
            'last_succeeded_at' => 'immutable_datetime',
            'last_failed_at' => 'immutable_datetime',
            'next_refresh_due_at' => 'immutable_datetime',
            'refresh_pending_since' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
