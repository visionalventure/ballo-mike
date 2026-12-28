<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Content\Models\SitePage;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Notifications\AccountAlreadyExists;
use App\Domain\Identity\Role;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RegisterUser
{
    public function __construct(private RecordAudit $audit) {}

    /** Behaves identically to the caller whether or not the address is taken. */
    public function __invoke(string $name, string $email, string $password, string $countryId, string $whatsapp): void
    {
        $existing = User::where('email', $email)->first();

        if ($existing) {
            Hash::make($password); // keep timing comparable
            $existing->notify(new AccountAlreadyExists);

            return;
        }

        try {
            $user = DB::transaction(function () use ($name, $email, $password, $countryId, $whatsapp) {
                $user = new User(compact('name', 'email', 'password'));
                $user->forceFill(['adult_attested_at' => now(), 'country_id' => $countryId, 'whatsapp_number' => $whatsapp])->save();
                $user->assignRole(Role::RegisteredUser->value);
                foreach (SitePage::whereIn('slug', ['terms', 'privacy'])->where('published', true)->get() as $page) {
                    DB::table('consent_logs')->insert([
                        'id' => (string) Str::uuid7(), 'user_id' => $user->id, 'document' => $page->slug,
                        'version' => $page->version, 'created_at' => now(),
                    ]);
                }
                ($this->audit)('auth.registered', $user, actorId: $user->id);

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            return; // lost a race with an identical registration
        }

        $user->sendEmailVerificationNotification();
    }
}
