<?php

namespace App\Domain\Tiers\Models;

use App\Domain\Profiles\Models\Profile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $profile_id
 * @property string $tier_id
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property string $reason
 * @property ListingTier $tier
 * @property Profile $profile
 */
class TierAssignment extends Model
{
    use HasUuids;

    protected $fillable = ['profile_id', 'tier_id', 'country_id', 'starts_at', 'ends_at', 'assigned_by', 'reason'];

    protected $attributes = ['cancelled_at' => null];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    /** @return BelongsTo<ListingTier, $this> */
    public function tier(): BelongsTo
    {
        return $this->belongsTo(ListingTier::class, 'tier_id');
    }

    /** @return BelongsTo<Profile, $this> */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Running now. Expiry needs no job: the clock is part of the query.
     *
     * @param  Builder<TierAssignment>  $query
     */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereNull('cancelled_at')->where('starts_at', '<=', now())->where('ends_at', '>', now())
            ->whereHas('tier', fn (Builder $tier) => $tier->where('enabled', true));
    }
}
