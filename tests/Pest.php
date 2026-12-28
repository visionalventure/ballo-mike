<?php

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Role;
use App\Domain\Locations\Models\Country;
use App\Domain\Media\Scanning\Scanner;
use App\Domain\Profiles\Actions\TransitionProfile;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\ProfileStatus;
use App\Domain\Services\Models\Service;
use App\Domain\Verification\Models\Verification;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->withoutVite();
        // Stands in for ClamAV: "EICAR" in the bytes counts as malware.
        app()->bind(Scanner::class, fn () => new class implements Scanner
        {
            public function isClean(string $bytes): bool
            {
                return ! str_contains($bytes, 'EICAR');
            }
        });
    })
    ->in('Feature', 'Security');

function staff(Role $role = Role::SuperAdmin): User
{
    return User::factory()->withTwoFactor()->role($role)->create();
}

function country(string $iso = 'ZZ', string $name = 'Testland'): Country
{
    $country = Country::create(['iso_code' => $iso, 'name' => $name, 'currency_code' => 'XTS']);
    $country->rule()->create();

    return $country->load('rule');
}

/** @return array<string, mixed> */
function approvedRules(array $overrides = []): array
{
    return array_merge([
        'enabled' => true,
        'legal_status' => 'approved',
        'approval_reference' => 'FICTIONAL-1',
        'reviewed_on' => today()->toDateString(),
        'next_review_on' => today()->addYear()->toDateString(),
        'policy_version' => '1.0',
        'minimum_age' => 18,
        'required_verifications' => ['age', 'identity'],
    ], $overrides);
}

/** An open, fictional country with one city and one service. */
function openCountry(string $iso = 'ZZ', string $name = 'Testland', array $rules = []): Country
{
    $country = country($iso, $name);
    $country->rule->update(approvedRules($rules));
    $region = $country->regions()->create(['name' => 'North', 'slug' => 'north']);
    $country->cities()->create(['region_id' => $region->id, 'name' => 'Sample City', 'slug' => 'sample-city']);
    $category = $country->categories()->create(['name' => 'Sample category', 'slug' => 'sample', 'enabled' => true]);
    $category->services()->create(['country_id' => $country->id, 'name' => 'Sample service']);

    return $country->load('rule');
}

/** A complete draft belonging to a new account. */
function listing(Country $country, ?User $owner = null): Profile
{
    $profile = Profile::factory()->make(['owner_id' => ($owner ?? User::factory()->create())->id]);
    $profile->forceFill(['country_id' => $country->id, 'gender_option_id' => $country->genders()->where('slug', 'female')->value('id')])->save();
    if (! $profile->owner()->firstOrFail()->isApproved()) {
        verify($profile->owner()->firstOrFail());
    }
    $profile->cities()->attach($country->cities()->sole()->id, ['country_id' => $country->id, 'is_primary' => true]);
    $profile->services()->attach(Service::where('country_id', $country->id)->value('id'), ['country_id' => $country->id]);

    return $profile->load('owner');
}

/** Stands in for the Phase 2 provider workflow. Exists only in tests. */
function verify(User $user, array $types = ['age', 'identity'], int $ageOver = 18): void
{
    foreach ($types as $type) {
        Verification::create([
            'subject_type' => $user->getMorphClass(), 'subject_id' => $user->id, 'type' => $type, 'status' => 'approved',
            'provider' => 'test', 'verified_age_over' => $type === 'age' ? $ageOver : null, 'verified_at' => now(),
        ]);
    }
}

function move(Profile $profile, ProfileStatus $to, ?User $actor, ?string $reason = null): Profile
{
    return app(TransitionProfile::class)($profile, $to, $actor, $reason);
}

function published(Country $country): Profile
{
    $profile = listing($country);
    $owner = $profile->owner;
    move($profile, ProfileStatus::PendingReview, $owner);
    move($profile, ProfileStatus::Approved, staff(Role::Moderator));

    return move($profile, ProfileStatus::Published, $owner)->load('owner');
}

/** An account whose identity check has been approved. */
function member(): User
{
    $user = User::factory()->create();
    verify($user);

    return $user;
}
