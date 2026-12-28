<?php

namespace App\Domain\Locations\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Locations\Models\City;
use App\Domain\Locations\Models\Region;
use Illuminate\Support\Str;

class AddPlaces
{
    public function __construct(private RecordAudit $audit) {}

    /**
     * One city per line. Names already present in the country are skipped.
     *
     * @return int number added
     */
    public function cities(Region $region, ?string $countyId, string $lines): int
    {
        $added = 0;

        foreach (preg_split('/\R/', $lines) ?: [] as $line) {
            $name = trim($line);
            $slug = Str::slug($name);

            if ($slug === '' || mb_strlen($name) > 100) {
                continue;
            }

            $city = City::firstOrCreate(
                ['country_id' => $region->country_id, 'slug' => $slug],
                ['name' => $name, 'region_id' => $region->id, 'county_id' => $countyId],
            );
            $added += (int) $city->wasRecentlyCreated;
        }

        ($this->audit)('cities.added', $region, ['count' => $added]);

        return $added;
    }
}
