<?php

namespace App\Domain\Tiers\Models;

use App\Domain\Locations\Models\Country;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A level of placement in one country. It changes where a listing appears, nothing else.
 *
 * @property string $id
 * @property string $country_id
 * @property string $name
 * @property int $rank
 * @property int|null $max_active
 * @property bool $enabled
 */
class ListingTier extends Model
{
    use HasUuids;

    protected $fillable = ['country_id', 'name', 'rank', 'max_active', 'enabled'];

    protected $attributes = ['max_active' => null, 'enabled' => false];

    protected function casts(): array
    {
        return ['rank' => 'integer', 'max_active' => 'integer', 'enabled' => 'boolean'];
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
}
