<?php

namespace App\Domain\Search;

use App\Domain\Agencies\Models\Agency;
use App\Domain\Compliance\Models\JurisdictionRule;
use App\Domain\Identity\Models\User;
use App\Domain\Locations\Models\City;
use App\Domain\Profiles\Models\GenderOption;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Search\Jobs\ReconcileIndex;
use App\Domain\Search\Jobs\SyncListing;
use App\Domain\Services\Models\Service;
use App\Domain\Services\Models\ServiceCategory;

/** Tells the index when something public may have changed. */
class IndexObserver
{
    public static function register(): void
    {
        $one = function (Profile $profile) {
            if (config('search.enabled')) {
                SyncListing::dispatch($profile->id);
            }
        };
        $all = function () {
            if (config('search.enabled')) {
                ReconcileIndex::dispatch();
            }
        };

        Profile::saved($one);
        Profile::deleted($one);

        foreach ([Agency::class, JurisdictionRule::class, GenderOption::class, ServiceCategory::class, Service::class, City::class] as $model) {
            $model::updated($all);
        }

        User::updated(fn (User $user) => $user->wasChanged('suspended_at') ? $all() : null);
    }
}
