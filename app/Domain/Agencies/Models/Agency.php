<?php

namespace App\Domain\Agencies\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Locations\Models\Country;
use App\Domain\Profiles\Models\Profile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $country_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string $status
 * @property string|null $status_reason
 * @property int $version
 * @property Country $country
 */
class Agency extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = ['name', 'description'];

    protected $attributes = ['status' => 'pending_review', 'status_reason' => null, 'description' => null, 'version' => 1, 'deleted_at' => null];

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'agency_members')->withPivot('role');
    }

    /** @return HasMany<Profile, $this> */
    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    /** @return HasMany<AgencyInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(AgencyInvitation::class);
    }

    /** @param Builder<Agency> $query */
    public function scopeVisibleToPublic(Builder $query): void
    {
        $query->where('status', 'approved')->whereHas('country', fn (Builder $country) => $country->available());
    }
}
