<?php

namespace App\Domain\Profiles\Models;

use App\Domain\Agencies\Models\Agency;
use App\Domain\Identity\Models\User;
use App\Domain\Locations\Models\City;
use App\Domain\Locations\Models\Country;
use App\Domain\Media\Models\Media;
use App\Domain\Profiles\Presence;
use App\Domain\Profiles\ProfileStatus;
use App\Domain\Services\Models\Service;
use App\Domain\Tiers\Models\TierAssignment;
use App\Domain\Verification\Models\Verification;
use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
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
 * @property string|null $gender_option_id
 * @property GenderOption|null $gender
 * @property ProfileStatus $status
 * @property string|null $status_reason
 * @property bool $show_online
 * @property Carbon|null $hidden_at
 * @property int $version
 * @property Carbon|null $published_at
 * @property Carbon|null $expires_at
 * @property Country $country
 * @property User $owner
 * @property Agency|null $agency
 * @property TierAssignment|null $currentTier
 */
class Profile extends Model
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = ['display_name', 'description'];

    protected $attributes = [
        'status' => 'draft', 'version' => 1, 'agency_id' => null, 'description' => null, 'gender_option_id' => null,
        'status_reason' => null, 'show_online' => false, 'hidden_at' => null, 'published_at' => null, 'expires_at' => null, 'deleted_at' => null,
    ];

    protected function casts(): array
    {
        return ['status' => ProfileStatus::class, 'show_online' => 'boolean', 'hidden_at' => 'datetime', 'published_at' => 'datetime', 'expires_at' => 'datetime'];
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

    /** @return HasMany<Media, $this> every upload, used to scope routes to this listing */
    public function media(): HasMany
    {
        return $this->hasMany(Media::class);
    }

    /** @return HasMany<Media, $this> photos the public may see, main one first */
    public function photos(): HasMany
    {
        return $this->hasMany(Media::class)->where('status', 'approved')->whereNotNull('owner_approved_at')->orderBy('position')->orderBy('id');
    }

    /** @return HasOne<TierAssignment, $this> the placement running now, if any */
    public function currentTier(): HasOne
    {
        return $this->hasOne(TierAssignment::class)->current()->latest('starts_at');
    }

    /** @return BelongsTo<GenderOption, $this> */
    public function gender(): BelongsTo
    {
        return $this->belongsTo(GenderOption::class, 'gender_option_id');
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

    /** Needs the owner loaded. */
    public function isOnline(): bool
    {
        return $this->show_online && (bool) $this->owner->last_seen_at?->gt(now()->subMinutes(Presence::MINUTES));
    }

    /** @param  Builder<Profile>  $query */
    public function scopeOnline(Builder $query): void
    {
        $query->where('profiles.show_online', true)
            ->whereHas('owner', fn (Builder $owner) => $owner->where('last_seen_at', '>', now()->subMinutes(Presence::MINUTES)));
    }

    /**
     * What the public may see. Every public page, list and sitemap goes through this.
     *
     * @param  Builder<Profile>  $query
     */
    public function scopeVisibleToPublic(Builder $query): void
    {
        $query->where('profiles.status', ProfileStatus::Published->value)
            ->whereNull('profiles.hidden_at') // held while a report is checked
            ->where(fn (Builder $q) => $q->whereNull('profiles.expires_at')->orWhere('profiles.expires_at', '>', now()))
            ->whereHas('country', fn (Builder $country) => $country->available())
            ->whereHas('owner', fn (Builder $owner) => $owner->whereNull('suspended_at'))
            ->where(fn (Builder $q) => $q->whereNull('profiles.agency_id')
                ->orWhereHas('agency', fn (Builder $agency) => $agency->where('status', 'approved')))
            // An option switched off for a country takes its listings off the site at once.
            ->where(fn (Builder $q) => $q->whereNull('profiles.gender_option_id')->orWhereHas('gender', fn (Builder $g) => $g->where('enabled', true)))
            // No required verification may be missing or expired.
            ->whereNotExists(fn (QueryBuilder $missing) => $missing
                ->from('jurisdiction_rules as rule')
                ->crossJoin(DB::raw(self::requiredSql()))
                ->whereColumn('rule.country_id', 'profiles.country_id')
                ->whereRaw(self::unmetRequirementSql()));
    }

    /** Every listed person is checked for age and identity, whatever else their country requires. */
    private static function requiredSql(): string
    {
        return "jsonb_array_elements_text(rule.required_verifications || '[\"age\",\"identity\"]'::jsonb) as required(type)";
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
            ->crossJoin(DB::raw(self::requiredSql()))
            ->where('profiles.id', $this->id)
            ->whereRaw(self::unmetRequirementSql())
            ->pluck('required.type')->map(fn (mixed $type) => (string) $type)->unique()->values()->all();
    }

    protected static function newFactory(): ProfileFactory
    {
        return ProfileFactory::new();
    }
}
