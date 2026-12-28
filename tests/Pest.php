<?php

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Role;
use App\Domain\Locations\Models\Country;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->withoutVite();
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
