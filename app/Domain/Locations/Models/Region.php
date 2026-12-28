<?php

namespace App\Domain\Locations\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $country_id
 * @property string $name
 */
class Region extends Model
{
    use HasUuids;

    protected $fillable = ['country_id', 'name', 'slug'];

    /** @return HasMany<City, $this> */
    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }

    /** @return HasMany<County, $this> */
    public function counties(): HasMany
    {
        return $this->hasMany(County::class);
    }
}
