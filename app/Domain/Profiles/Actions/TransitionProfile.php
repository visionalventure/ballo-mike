<?php

namespace App\Domain\Profiles\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Notifications\DecisionNotice;
use App\Domain\Identity\Permission;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\ProfileStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The only code that changes a listing's status. */
class TransitionProfile
{
    public function __construct(private RecordAudit $audit) {}

    /** A null actor is the system (scheduled expiry). */
    public function __invoke(Profile $profile, ProfileStatus $to, ?User $actor, ?string $reason = null, ?int $expectedVersion = null): Profile
    {
        return DB::transaction(function () use ($profile, $to, $actor, $reason, $expectedVersion) {
            $locked = Profile::query()->lockForUpdate()->findOrFail($profile->id);
            $from = $locked->status;

            if ($expectedVersion !== null && $locked->version !== $expectedVersion) {
                $this->fail('This listing changed after you opened it. Reload and look again.');
            }

            $allowed = $from->transitions()[$to->value] ?? [];

            if (array_intersect($allowed, $this->actorKinds($locked, $actor)) === []) {
                $this->fail("A listing that is {$from->label()} cannot be moved to {$to->label()} by you.");
            }

            if (in_array($to, [ProfileStatus::Rejected, ProfileStatus::Suspended], true) && blank($reason)) {
                $this->fail('Give a reason the owner can read.');
            }

            if ($to === ProfileStatus::PendingReview && $from !== ProfileStatus::Suspended) {
                $this->assertComplete($locked);
            }

            if ($to === ProfileStatus::Published) {
                $this->assertPublishable($locked);
                $locked->published_at = now();
                $locked->expires_at = now()->addDays((int) config('listings.lifetime_days'));
            }

            $locked->status = $to;
            $locked->status_reason = in_array($to, [ProfileStatus::Rejected, ProfileStatus::Suspended], true) ? $reason : null;
            $locked->save();

            $locked->history()->create([
                'from_status' => $from->value, 'to_status' => $to->value, 'actor_id' => $actor?->id, 'reason' => $reason,
            ]);
            ($this->audit)('listing.'.$to->value, $locked, ['from' => $from->value], $actor?->id);
            $this->tellOwner($locked, $to, $actor);

            return $locked;
        });
    }

    /** Only about things someone else did, or that happened by itself. */
    private function tellOwner(Profile $profile, ProfileStatus $to, ?User $actor): void
    {
        $subject = match ($to) {
            ProfileStatus::Approved => 'Your listing was approved',
            ProfileStatus::Rejected => 'Your listing was not approved',
            ProfileStatus::Suspended => 'Your listing was suspended',
            ProfileStatus::Expired => 'Your listing has expired',
            default => null,
        };

        if ($subject && $actor?->id !== $profile->owner_id && ($actor === null || $actor->can(Permission::ModerateListings->value))) {
            $profile->owner()->firstOrFail()->notify(new DecisionNotice($subject, route('account.listings.edit', $profile->id)));
        }
    }

    /** @return list<string> */
    private function actorKinds(Profile $profile, ?User $actor): array
    {
        if ($actor === null) {
            return ['system'];
        }

        $kinds = [];

        if ($profile->owner_id === $actor->id) {
            $kinds[] = 'owner';
        } elseif ($actor->can(Permission::ModerateListings->value)) {
            // Staff never moderate their own listing.
            $kinds[] = 'moderator';
        }

        if ($profile->agency_id && DB::table('agency_members')->where('agency_id', $profile->agency_id)->where('user_id', $actor->id)->exists()) {
            $kinds[] = 'agency';
        }

        return $kinds;
    }

    private function assertComplete(Profile $profile): void
    {
        $profile->load(['cities', 'services', 'gender', 'owner']);

        if (! $profile->owner->isApproved()) {
            $this->fail('The identity check must be approved before this can be reviewed.');
        }

        $missing = array_keys(array_filter([
            'a gender option' => ! $profile->gender?->enabled && $profile->country()->firstOrFail()->genders()->where('enabled', true)->exists(),
            'a description' => blank($profile->description),
            'a city' => $profile->cities->isEmpty(),
            'at least one service' => $profile->services->isEmpty(),
        ]));

        if ($missing !== []) {
            $this->fail('Add '.implode(', ', $missing).' before sending this for review.');
        }
    }

    private function assertPublishable(Profile $profile): void
    {
        $profile->load(['country', 'agency']);

        if (! $profile->country()->available()->exists()) {
            $this->fail('This country is not open at the moment.');
        }

        if ($profile->agency && $profile->agency->status !== 'approved') {
            $this->fail('The affiliated agency is not approved.');
        }

        if ($missing = $profile->missingVerifications()) {
            $this->fail('Verification still needed: '.implode(', ', $missing).'.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['status' => $message]);
    }
}
