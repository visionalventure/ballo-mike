<?php

namespace App\Domain\Profiles\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Role;
use App\Domain\Locations\Models\Country;
use App\Domain\Profiles\Models\Profile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateProfile
{
    public function __construct(private RecordAudit $audit) {}

    public function __invoke(User $owner, Country $country, string $displayName): Profile
    {
        if (! $owner->isApproved()) {
            throw ValidationException::withMessages(['display_name' => 'Your account must be approved first.']);
        }

        if (! Country::query()->available()->whereKey($country->id)->exists()) {
            throw ValidationException::withMessages(['country_id' => 'Listings are not open in that country.']);
        }

        if (Profile::where('owner_id', $owner->id)->count() >= (int) config('listings.max_per_owner')) {
            throw ValidationException::withMessages(['display_name' => 'You have reached the listing limit for one account.']);
        }

        return DB::transaction(function () use ($owner, $country, $displayName) {
            $profile = new Profile(['display_name' => $displayName]);
            $profile->forceFill([
                'owner_id' => $owner->id,
                'country_id' => $country->id,
                'slug' => (Str::slug($displayName) ?: 'listing').'-'.Str::lower(Str::random(8)),
            ])->save();

            $owner->assignRole(Role::ListingOwner->value);
            $profile->history()->create(['from_status' => null, 'to_status' => 'draft', 'actor_id' => $owner->id]);
            ($this->audit)('listing.created', $profile, actorId: $owner->id);

            return $profile;
        });
    }
}
