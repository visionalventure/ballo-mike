<?php

namespace App\Console\Commands;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Actions\PasswordRules;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Role;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class MakeSuperAdmin extends Command
{
    protected $signature = 'app:make-super-admin {email} {--name=Administrator}';

    protected $description = 'Create a super administrator. The password is prompted, never passed as an argument.';

    public function handle(RecordAudit $audit): int
    {
        $email = Str::lower($this->argument('email'));
        $password = (string) $this->secret('Password (12 characters or more)');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password, 'password_confirmation' => (string) $this->secret('Repeat password')],
            ['email' => ['required', 'email'], 'password' => PasswordRules::get()],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('An account with that address already exists.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($email, $password, $audit) {
            $user = new User(['name' => $this->option('name'), 'email' => $email, 'password' => $password]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole(Role::SuperAdmin->value);
            $audit('role.assigned', $user, ['role' => Role::SuperAdmin->value, 'via' => 'console']);
        });

        $this->info('Super administrator created. Sign in and turn on two-factor authentication.');

        return self::SUCCESS;
    }
}
