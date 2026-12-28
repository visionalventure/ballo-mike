<?php

namespace App\Domain\Agencies\Actions;

use App\Domain\Agencies\Models\Agency;
use App\Domain\Agencies\Models\AgencyInvitation;
use App\Domain\Agencies\Notifications\AgencyInvite;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Role;
use App\Domain\Locations\Models\City;
use App\Domain\Locations\Models\Country;
use App\Domain\Profiles\Actions\CreateProfile;
use App\Domain\Profiles\Actions\TransitionProfile;
use App\Domain\Profiles\Actions\UpdateProfile;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\ProfileStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageAgency
{
    public function __construct(
        private RecordAudit $audit,
        private TransitionProfile $transition,
        private CreateProfile $createProfile,
        private UpdateProfile $updateProfile,
    ) {}

    public function create(User $owner, Country $country, string $name, ?string $description): Agency
    {
        if (! $owner->isApproved()) {
            throw ValidationException::withMessages(['name' => 'Your account must be approved first.']);
        }

        if (! Country::query()->available()->whereKey($country->id)->exists()) {
            throw ValidationException::withMessages(['country_id' => 'Agencies are not open in that country.']);
        }

        if (DB::table('agency_members')->where('user_id', $owner->id)->where('role', 'owner')->exists()) {
            throw ValidationException::withMessages(['name' => 'You already own an agency.']);
        }

        return DB::transaction(function () use ($owner, $country, $name, $description) {
            $agency = new Agency(compact('name', 'description'));
            $agency->forceFill(['country_id' => $country->id, 'slug' => (Str::slug($name) ?: 'agency').'-'.Str::lower(Str::random(8))])->save();
            $agency->members()->attach($owner->id, ['id' => (string) Str::uuid7(), 'role' => 'owner']);
            $owner->assignRole(Role::AgencyOwner->value);
            ($this->audit)('agency.created', $agency, actorId: $owner->id);

            return $agency;
        });
    }

    public function update(Agency $agency, string $name, ?string $description): void
    {
        $agency->fill(compact('name', 'description'));

        if (! $agency->isDirty()) {
            return;
        }

        // Changed text is reviewed again. A suspension is not lifted by editing.
        if ($agency->status !== 'suspended') {
            $agency->forceFill(['status' => 'pending_review', 'status_reason' => null]);
        }

        $agency->forceFill(['version' => $agency->version + 1])->save();
        ($this->audit)('agency.updated', $agency);
    }

    /** @param  array{display_name?: string|null, city_id?: string|null, description?: string|null}  $prepared */
    public function invite(Agency $agency, string $email, string $kind, array $prepared = []): void
    {
        $prepared = $kind === 'listing' ? $prepared : [];

        if (($prepared['city_id'] ?? null) && ! City::where('country_id', $agency->country_id)->whereKey($prepared['city_id'])->exists()) {
            throw ValidationException::withMessages(['city_id' => 'Choose a city in the agency\'s country.']);
        }

        AgencyInvitation::updateOrCreate(
            ['agency_id' => $agency->id, 'email' => Str::lower($email), 'kind' => $kind],
            [
                'expires_at' => now()->addDays(14), 'display_name' => $prepared['display_name'] ?? null,
                'city_id' => $prepared['city_id'] ?? null, 'description' => $prepared['description'] ?? null,
            ],
        );

        // Sent whether or not an account exists, so the agency learns nothing about who is registered.
        Notification::route('mail', Str::lower($email))->notify(new AgencyInvite($agency->name, $kind));
        ($this->audit)('agency.invited', $agency, ['kind' => $kind]);
    }

    /** The invited person accepts: joins as manager, or affiliates a listing they own. */
    public function accept(AgencyInvitation $invitation, User $user, ?Profile $profile): void
    {
        abort_unless($invitation->email === Str::lower($user->email) && $user->hasVerifiedEmail() && $invitation->expires_at->isFuture(), 404);

        if (! $user->isApproved()) {
            throw ValidationException::withMessages(['profile_id' => 'Your account must be approved first.']);
        }

        DB::transaction(function () use ($invitation, $user, $profile) {
            $agency = $invitation->agency()->firstOrFail();

            if ($invitation->kind === 'manager') {
                if (! $agency->members()->where('users.id', $user->id)->exists()) {
                    $agency->members()->attach($user->id, ['id' => (string) Str::uuid7(), 'role' => 'manager']);
                }
                $user->assignRole(Role::AgencyManager->value);
            } else {
                // The agency's preparation becomes the person's own draft. Only they can publish it.
                if (! $profile && $invitation->display_name) {
                    $profile = $this->takeOver($invitation, $agency, $user);
                }

                if (! $profile || $profile->owner_id !== $user->id || $profile->country_id !== $agency->country_id || $profile->agency_id) {
                    throw ValidationException::withMessages(['profile_id' => 'Choose one of your unaffiliated listings in the agency\'s country.']);
                }
                $profile->forceFill(['agency_id' => $agency->id, 'version' => $profile->version + 1])->save();
                ($this->audit)('listing.agency_joined', $profile, ['agency_id' => $agency->id]);
            }

            ($this->audit)('agency.invitation_accepted', $agency, ['kind' => $invitation->kind]);
            $invitation->delete();
        });
    }

    private function takeOver(AgencyInvitation $invitation, Agency $agency, User $user): Profile
    {
        $profile = ($this->createProfile)($user, $agency->country()->firstOrFail(), (string) $invitation->display_name);

        return ($this->updateProfile)($profile, $user, [
            'display_name' => $invitation->display_name, 'description' => $invitation->description,
            'city_id' => $invitation->city_id, 'service_ids' => [], 'rates' => [],
        ], $profile->version);
    }

    /** The listed person can always leave; the agency can always let go. */
    public function detach(Profile $profile, User $actor): void
    {
        DB::transaction(function () use ($profile, $actor) {
            // Leaving must not bring back, unreviewed, a listing its agency was keeping hidden.
            if ($profile->status === ProfileStatus::Published && $profile->agency()->where('status', '!=', 'approved')->exists()) {
                $profile = ($this->transition)($profile, ProfileStatus::Approved, $actor);
            }

            $agencyId = $profile->agency_id;
            $profile->forceFill(['agency_id' => null, 'version' => $profile->version + 1])->save();
            ($this->audit)('listing.agency_left', $profile, ['agency_id' => $agencyId]);
        });
    }

    public function removeManager(Agency $agency, User $member): void
    {
        abort_unless($agency->members()->where('users.id', $member->id)->wherePivot('role', 'manager')->exists(), 404);
        $agency->members()->detach($member->id);
        ($this->audit)('agency.manager_removed', $agency, ['user_id' => $member->id]);
    }
}
