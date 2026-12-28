<?php

namespace App\Domain\Profiles\Models;

use App\Domain\Agencies\Models\Agency;
use App\Domain\Identity\Models\User;
use App\Domain\Locations\Models\City;
use App\Domain\Locations\Models\Country;
use App\Domain\Profiles\ProfileStatus;
use App\Domain\Services\Models\Service;
use App\Domain\Verification\Models\Verification;
use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property string $id
 * @property string $owner_id
 * @property string $country_id
 * @property string|null $agency_id
 * @property string $display_name
 * @property string $slug
 * @property string|null $description
 * @property ProfileStatus $status
 * @property string|null $status_reason
 * @property int $version
 * @property Carbon|null $published_at
 * @property Carbon|null $expires_at
 * @property Country $country
 * @property User $owner
 * @property Agency|null $agency
 */
class Profile extends Model
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = ['display_name', 'description'];

    protected $attributes = [
        'status' => 'draft', 'version' => 1, 'agency_id' => null, 'description' => null,
        'status_reason' => null, 'published_at' => null, 'expires_at' => null, 'deleted_at' => null,
    ];

    protected function casts(): array
    {
        return ['status' => ProfileStatus::class, 'published_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** @return BelongsTo<Agency, $this> */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    /** @return BelongsToMany<City, $this> */
    public function cities(): BelongsToMany
    {
        return $this->belongsToMany(City::class, 'profile_locations')->withPivot('is_primary')->orderByDesc('profile_locations.is_primary');
    }

    /** @return BelongsToMany<Service, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'profile_services')->orderBy('name');
    }

    /** @return HasMany<Rate, $this> */
    public function rates(): HasMany
    {
        return $this->hasMany(Rate::class)->orderBy('amount_minor');
    }

    /** @return HasMany<ContactPreference, $this> */
    public function contacts(): HasMany
    {
        return $this->hasMany(ContactPreference::class)->orderBy('method');
    }

    /** @return HasMany<StatusHistory, $this> */
    public function history(): HasMany
    {
        return $this->hasMany(StatusHistory::class)->latest('created_at')->latest('id');
    }

    /** @return MorphMany<Verification, $this> */
    public function verifications(): MorphMany
    {
        return $this->morphMany(Verification::class, 'subject');
    }

    /**
     * What the public may see. Every public page, list and sitemap goes through this.
     *
     * @param  Builder<Profile>  $query
     */
    public function scopeVisibleToPublic(Builder $query): void
    {
        $query->where('profiles.status', ProfileStatus::Published->value)
            ->where(fn (Builder $q) => $q->whereNull('profiles.expires_at')->orWhere('profiles.expires_at', '>', now()))
            ->whereHas('country', fn (Builder $country) => $country->available())
            ->whereHas('owner', fn (Builder $owner) => $owner->whereNull('suspended_at'))
            ->where(fn (Builder $q) => $q->whereNull('profiles.agency_id')
                ->orWhereHas('agency', fn (Builder $agency) => $agency->where('status', 'approved')))
            // No required verification may be missing or expired.
            ->whereNotExists(fn (QueryBuilder $missing) => $missing
                ->from('jurisdiction_rules as rule')
                ->crossJoin(DB::raw('jsonb_array_elements_text(rule.required_verifications) as required(type)'))
                ->whereColumn('rule.country_id', 'profiles.country_id')
                ->whereRaw(self::unmetRequirementSql()));
    }

    /**
     * True for a "required" row that the current profile does not satisfy. The one place this rule
     * lives: the public scope and the owner's checklist both use it.
     */
    public static function unmetRequirementSql(): string
    {
        $valid = "v.status = 'approved' AND (v.expires_at IS NULL OR v.expires_at > now())";

        return <<<SQL
            CASE required.type
                WHEN 'email' THEN NOT EXISTS (SELECT 1 FROM users u WHERE u.id = profiles.owner_id AND u.email_verified_at IS NOT NULL)
                WHEN 'age' THEN NOT EXISTS (SELECT 1 FROM verifications v WHERE v.subject_id = profiles.owner_id
                    AND v.type = 'age' AND v.verified_age_over >= rule.minimum_age AND {$valid})
                WHEN 'identity' THEN NOT EXISTS (SELECT 1 FROM verifications v WHERE v.subject_id = profiles.owner_id
                    AND v.type = 'identity' AND {$valid})
                WHEN 'business' THEN profiles.agency_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM verifications v
                    WHERE v.subject_id = profiles.agency_id AND v.type = 'business' AND {$valid})
                WHEN 'listing' THEN NOT EXISTS (SELECT 1 FROM verifications v WHERE v.subject_id = profiles.id
                    AND v.type = 'listing' AND {$valid})
                ELSE true
            END
            SQL;
    }

    /** @return list<string> verification types this listing still lacks */
    public function missingVerifications(): array
    {
        return DB::table('profiles')
            ->join('jurisdiction_rules as rule', 'rule.country_id', '=', 'profiles.country_id')
            ->crossJoin(DB::raw('jsonb_array_elements_text(rule.required_verifications) as required(type)'))
            ->where('profiles.id', $this->id)
            ->whereRaw(self::unmetRequirementSql())
            ->pluck('required.type')->map(fn (mixed $type) => (string) $type)->values()->all();
    }

    protected static function newFactory(): ProfileFactory
    {
        return ProfileFactory::new();
    }
}
