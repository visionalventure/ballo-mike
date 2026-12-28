<?php

namespace App\Domain\Agencies\Policies;

use App\Domain\Agencies\Models\Agency;
use App\Domain\Identity\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\DB;

class AgencyPolicy
{
    public function view(User $user, Agency $agency): Response
    {
        return $this->role($user, $agency) ? Response::allow() : Response::denyAsNotFound();
    }

    /** Editing the agency and managing its people is the owner's job. */
    public function manage(User $user, Agency $agency): Response
    {
        return match ($this->role($user, $agency)) {
            'owner' => Response::allow(),
            'manager' => Response::deny('Only the agency owner can do that.'),
            default => Response::denyAsNotFound(),
        };
    }

    private function role(User $user, Agency $agency): ?string
    {
        return DB::table('agency_members')->where('agency_id', $agency->id)->where('user_id', $user->id)->value('role');
    }
}
