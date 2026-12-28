<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    public function __construct(private RecordAudit $audit) {}

    /** @param array<string, string> $input */
    public function reset(User|\Illuminate\Foundation\Auth\User $user, array $input): void
    {
        Validator::make($input, ['password' => PasswordRules::get()])->validate();

        DB::transaction(function () use ($user, $input) {
            $user->forceFill(['password' => $input['password']])->save();
            DB::table('sessions')->where('user_id', $user->getKey())->delete();
            ($this->audit)('auth.password_reset', $user, actorId: $user->getKey());
        });
    }
}
