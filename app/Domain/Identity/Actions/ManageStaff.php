<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Role;
use Illuminate\Validation\ValidationException;

class ManageStaff
{
    /** Super administrator is deliberately absent: it is granted on the server only. */
    public const ASSIGNABLE = [Role::Moderator, Role::VerificationSpecialist];

    public function __construct(private RecordAudit $audit) {}

    public function grant(User $actor, string $email, Role $role): void
    {
        $user = User::where('email', mb_strtolower(trim($email)))->first();

        if (! $user || ! $user->hasVerifiedEmail() || $user->isSuspended()) {
            $this->fail('There is no active account with a confirmed email at that address. Ask them to register first.');
        }

        $this->guard($actor, $user, $role);
        $user->assignRole($role->value);
        ($this->audit)('staff.role_granted', $user, ['role' => $role->value]);
    }

    public function revoke(User $actor, User $user, Role $role): void
    {
        $this->guard($actor, $user, $role);
        $user->removeRole($role->value);
        ($this->audit)('staff.role_revoked', $user, ['role' => $role->value]);
    }

    private function guard(User $actor, User $user, Role $role): void
    {
        abort_unless(in_array($role, self::ASSIGNABLE, true), 403);

        if ($actor->is($user)) {
            $this->fail('You cannot change your own access.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['staff_email' => $message]);
    }
}
