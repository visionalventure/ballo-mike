<?php

namespace App\Domain\Services\Models;

use App\Domain\Locations\Models\Country;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $country_id
 * @property string $name
 * @property string $slug
 * @property bool $enabled
 */
class ServiceCategory extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'slug', 'enabled'];

    protected $attributes = ['enabled' => false];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
}
