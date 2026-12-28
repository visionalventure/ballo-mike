<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;

class UpdateUserPassword implements UpdatesUserPasswords
{
    public function __construct(private RecordAudit $audit) {}

    /** @param array<string, string> $input */
    public function update(User $user, array $input): void
    {
        Validator::make($input, [
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => PasswordRules::get(),
        ])->validateWithBag('updatePassword');

        $user->forceFill(['password' => $input['password']])->save();

        DB::table('sessions')->where('user_id', $user->getKey())->where('id', '!=', session()->getId())->delete();

        ($this->audit)('auth.password_changed', $user);
    }
}
