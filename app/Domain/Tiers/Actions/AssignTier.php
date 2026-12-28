<?php

namespace App\Domain\Tiers\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Tiers\Models\ListingTier;
use App\Domain\Tiers\Models\TierAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Stage 1: staff give placement by hand. No money is involved. */
class AssignTier
{
    public function __construct(private RecordAudit $audit) {}

    public function __invoke(Profile $profile, ListingTier $tier, User $actor, int $days, string $reason): TierAssignment
    {
        abort_if($profile->owner_id === $actor->id || ($profile->agency_id && DB::table('agency_members')
            ->where('agency_id', $profile->agency_id)->where('user_id', $actor->id)->exists()),
            403, 'You cannot feature your own listing.');

        return DB::transaction(function () use ($profile, $tier, $actor, $days, $reason) {
            // Locking the tier makes the limit hold when two people assign at once.
            $tier = ListingTier::query()->lockForUpdate()->findOrFail($tier->id);
            Profile::query()->lockForUpdate()->findOrFail($profile->id);

            if (! $tier->enabled || $tier->country_id !== $profile->country_id) {
                $this->fail('That tier is not available for this listing.');
            }

            if (! Profile::query()->visibleToPublic()->whereKey($profile->id)->exists()) {
                $this->fail('Only a listing the public can see may be featured.');
            }

            $taken = TierAssignment::query()->current()->where('tier_id', $tier->id)->where('profile_id', '!=', $profile->id)->count();

            if ($tier->max_active !== null && $taken >= $tier->max_active) {
                $this->fail('All places in this tier are taken.');
            }

            // One tier at a time: the new one replaces whatever was running.
            TierAssignment::where('profile_id', $profile->id)->whereNull('cancelled_at')->where('ends_at', '>', now())
                ->update(['cancelled_at' => now(), 'cancelled_by' => $actor->id]);

            $assignment = TierAssignment::create([
                'profile_id' => $profile->id, 'tier_id' => $tier->id, 'country_id' => $profile->country_id,
                'starts_at' => now(), 'ends_at' => now()->addDays($days), 'assigned_by' => $actor->id, 'reason' => $reason,
            ]);
            ($this->audit)('tier.assigned', $profile, ['tier' => $tier->name, 'days' => $days]);

            return $assignment;
        });
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['listing' => $message]);
    }
}
