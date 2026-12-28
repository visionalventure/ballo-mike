<?php

namespace App\Domain\Locations\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $country_id
 * @property string $name
 * @property string $slug
 * @property Country $country
 * @property Region $region
 */
class City extends Model
{
    use HasUuids;

    protected $fillable = ['country_id', 'region_id', 'county_id', 'name', 'slug'];

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }
}
