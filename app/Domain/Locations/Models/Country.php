<?php

namespace App\Domain\Locations\Models;

use App\Domain\Compliance\Models\JurisdictionRule;
use App\Domain\Profiles\Models\GenderOption;
use App\Domain\Services\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property string $id
 * @property string $iso_code
 * @property string $name
 * @property string $currency_code
 * @property string|null $dial_code
 * @property JurisdictionRule $rule
 */
class Country extends Model
{
    use HasUuids;

    protected $fillable = ['iso_code', 'name', 'currency_code', 'dial_code'];

    protected $attributes = ['dial_code' => null];

    protected static function booted(): void
    {
        static::created(fn (Country $country) => $country->genders()->createMany(GenderOption::DEFAULTS));
    }

    /** @return HasMany<GenderOption, $this> */
    public function genders(): HasMany
    {
        return $this->hasMany(GenderOption::class)->orderBy('position')->orderBy('name');
    }

    /** @return HasOne<JurisdictionRule, $this> */
    public function rule(): HasOne
    {
        return $this->hasOne(JurisdictionRule::class);
    }

    /** @return HasMany<ServiceCategory, $this> */
    public function categories(): HasMany
    {
        return $this->hasMany(ServiceCategory::class);
    }

    /** @return HasMany<Region, $this> */
    public function regions(): HasMany
    {
        return $this->hasMany(Region::class);
    }

    /** @return HasMany<City, $this> */
    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }

    /**
     * The only definition of "open to the public". Anything public must go through it.
     *
     * @param  Builder<Country>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->whereHas('rule', fn (Builder $rule) => $rule
            ->where('enabled', true)
            ->whereDate('next_review_on', '>=', today()));
    }
}
