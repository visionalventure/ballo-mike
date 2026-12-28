<?php

namespace App\Console\Commands;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Role;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class AssignRole extends Command
{
    protected $signature = 'app:assign-role {email} {role : moderator, verification_specialist or finance_admin}';

    protected $description = 'Give an existing account a staff role.';

    public function handle(RecordAudit $audit): int
    {
        $user = User::where('email', Str::lower($this->argument('email')))->first();
        $role = Role::tryFrom($this->argument('role'));

        if (! $user || ! in_array($role, [Role::Moderator, Role::VerificationSpecialist, Role::FinanceAdmin], true)) {
            $this->error('Unknown account or role.');

            return self::FAILURE;
        }

        $user->assignRole($role->value);
        $audit('role.assigned', $user, ['role' => $role->value, 'via' => 'console']);
        $this->info('Role assigned.');

        return self::SUCCESS;
    }
}
