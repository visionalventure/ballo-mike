<?php

namespace App\Domain\Profiles\Policies;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Permission;
use App\Domain\Profiles\Models\Profile;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\DB;

/** Deny by default. A stranger is told the listing does not exist. */
class ProfilePolicy
{
    public function view(User $user, Profile $profile): Response
    {
        return $this->manages($user, $profile) || $user->can(Permission::ModerateListings->value)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Profile $profile): Response
    {
        return $this->manages($user, $profile) ? Response::allow() : Response::denyAsNotFound();
    }

    /** Ownership-only acts: publishing, archiving, contacts, leaving an agency. */
    public function own(User $user, Profile $profile): Response
    {
        return $profile->owner_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    private function manages(User $user, Profile $profile): bool
    {
        return $profile->owner_id === $user->id || ($profile->agency_id !== null
            && DB::table('agency_members')->where('agency_id', $profile->agency_id)->where('user_id', $user->id)->exists());
    }
}
