<?php

declare(strict_types=1);

namespace App\Features\Profiles\Models;

use Carbon\CarbonImmutable;
use Database\Factories\CustomerAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property bool $is_heavy
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, Profile> $profiles
 * @property-read int|null $profiles_count
 *
 * @method static \Database\Factories\CustomerAccountFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CustomerAccount newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CustomerAccount newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CustomerAccount query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CustomerAccount whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CustomerAccount whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CustomerAccount whereIsHeavy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CustomerAccount whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CustomerAccount whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
#[Fillable(['name', 'is_heavy'])]
final class CustomerAccount extends Model
{
    /** @use HasFactory<CustomerAccountFactory> */
    use HasFactory;

    /**
     * @return HasMany<Profile, $this>
     */
    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class, 'account_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_heavy' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
