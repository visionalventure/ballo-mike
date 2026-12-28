<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Content\Models\SitePage;
use App\Domain\Identity\AccountType;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Notifications\AccountAlreadyExists;
use App\Domain\Identity\Role;
use App\Domain\Locations\Models\Country;
use App\Domain\Profiles\Actions\CreateProfile;
use App\Domain\Profiles\Actions\UpdateProfile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RegisterUser
{
    public function __construct(private RecordAudit $audit, private CreateProfile $create, private UpdateProfile $update) {}

    /**
     * @param  array<string, mixed>  $data  validated by RegisterRequest
     * @return User|null null when the address already has an account
     */
    public function __invoke(AccountType $type, array $data): ?User
    {
        $existing = User::where('email', $data['email'])->first();

        if ($existing) {
            Hash::make($data['password']); // keep timing comparable
            $existing->notify(new AccountAlreadyExists);

            return null;
        }

        try {
            $user = DB::transaction(function () use ($type, $data) {
                $user = new User([
                    'name' => $type === AccountType::Profile ? $data['display_name'] : $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                ]);
                $user->forceFill([
                    'adult_attested_at' => now(), 'account_type' => $type->value,
                    'country_id' => $data['country_id'], 'whatsapp_number' => $data['whatsapp_number'],
                    'date_of_birth' => $data['date_of_birth'] ?? null,
                ])->save();
                $user->assignRole(Role::RegisteredUser->value);

                foreach (SitePage::whereIn('slug', ['terms', 'privacy'])->where('published', true)->get() as $page) {
                    DB::table('consent_logs')->insert([
                        'id' => (string) Str::uuid7(), 'user_id' => $user->id, 'document' => $page->slug,
                        'version' => $page->version, 'created_at' => now(),
                    ]);
                }
                ($this->audit)('auth.registered', $user, ['type' => $type->value], $user->id);

                if ($type === AccountType::Profile) {
                    $this->draft($user, $data);
                }

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            return null; // lost a race with an identical registration
        }

        $user->sendEmailVerificationNotification();

        return $user;
    }

    /**
     * Keeps what was typed at sign-up. A draft is private until checked and reviewed.
     *
     * @param  array<string, mixed>  $data
     */
    private function draft(User $user, array $data): void
    {
        $profile = ($this->create)($user, Country::findOrFail($data['country_id']), $data['display_name']);
        $calls = (bool) ($data['calls'] ?? false);

        ($this->update)($profile, $user, [
            'display_name' => $data['display_name'],
            'description' => $data['description'] ?? null,
            'gender_option_id' => $data['gender_option_id'],
            'city_id' => $data['city_id'],
            'service_ids' => $data['service_ids'] ?? [],
            'rates' => $data['rates'] ?? [],
            'contacts' => [
                'whatsapp' => ['value' => $data['whatsapp_number'], 'is_public' => true],
                ...($calls ? ['phone' => ['value' => $data['whatsapp_number'], 'is_public' => true]] : []),
            ],
        ], $profile->version);
    }
}
