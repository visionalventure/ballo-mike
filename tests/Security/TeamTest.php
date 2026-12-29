<?php

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Role;
use App\Domain\Safety\Models\CountrySafety;
use App\Domain\Safety\Models\SafetyContact;
use App\Domain\Safety\Notifications\UrgentReport;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->admin = staff();
    $this->actingAs($this->admin)->withSession(['auth.password_confirmed_at' => time()]);
});

it('is for super administrators only', function (Role $role) {
    $this->actingAs(staff($role))->get('/admin/team')->assertForbidden();
    $this->post('/admin/team/staff', ['staff_email' => 'a@example.test', 'role' => 'moderator'])->assertForbidden();
})->with([Role::Moderator, Role::VerificationSpecialist]);

it('asks for the password again before changing access or contacts', function () {
    $this->withSession(['auth.password_confirmed_at' => 0]);

    $this->post('/admin/team/staff', ['staff_email' => 'a@example.test', 'role' => 'moderator'])->assertRedirect('/user/confirm-password');
    $this->put('/admin/team/contacts', [])->assertRedirect('/user/confirm-password');
});

it('gives and removes staff access to an existing account', function () {
    $user = User::factory()->create();

    $this->post('/admin/team/staff', ['staff_email' => $user->email, 'role' => 'moderator'])->assertSessionHasNoErrors();
    expect($user->fresh()->hasRole(Role::Moderator->value))->toBeTrue();

    $this->delete("/admin/team/staff/{$user->id}/moderator")->assertRedirect();
    expect($user->fresh()->hasRole(Role::Moderator->value))->toBeFalse();
});

it('never hands out super administrator, or changes your own access', function () {
    $user = User::factory()->create();

    $this->post('/admin/team/staff', ['staff_email' => $user->email, 'role' => 'super_admin'])->assertSessionHasErrors('role');
    $this->post('/admin/team/staff', ['staff_email' => $this->admin->email, 'role' => 'moderator'])->assertSessionHasErrors('staff_email');
    $this->delete("/admin/team/staff/{$user->id}/super_admin")->assertForbidden();
    $this->post('/admin/team/staff', ['staff_email' => 'nobody@example.test', 'role' => 'moderator'])->assertSessionHasErrors('staff_email');
});

it('stores safety contacts encrypted and emails the lead and deputy about serious reports', function () {
    Notification::fake();
    $this->put('/admin/team/contacts', ['contacts' => [
        'lead' => ['name' => 'Fictional Lead', 'email' => 'lead@example.test'],
        'deputy' => ['name' => 'Fictional Deputy', 'phone' => '+15550100999', 'email' => 'deputy@example.test'],
        'lawyer' => ['name' => ''],
    ]])->assertSessionHasNoErrors();

    expect(SafetyContact::count())->toBe(2)
        ->and(DB::table('safety_contacts')->where('role', 'deputy')->value('name'))->not->toContain('Fictional');
    $this->get('/admin/team')->assertSee('Fictional Deputy')->assertSee('Cannot open reports yet');

    $profile = published(openCountry());
    app('auth')->forgetGuards();
    $this->post("/listings/{$profile->slug}/report", ['reason' => 'underage'])->assertRedirect();

    Notification::assertSentOnDemand(UrgentReport::class,
        fn ($notification, $channels, AnonymousNotifiable $to) => $to->routes['mail'] === 'deputy@example.test');
    Notification::assertSentOnDemandTimes(UrgentReport::class, 2);
});

it('shows a country\'s emergency details beside its reports', function () {
    $country = openCountry();
    $profile = published($country);
    $this->actingAs($this->admin)->put("/admin/team/countries/{$country->id}", ['emergency_number' => '000-FICTIONAL'])->assertRedirect('/admin/team');
    app('auth')->forgetGuards();
    $this->post("/listings/{$profile->slug}/report", ['reason' => 'fake']);

    expect(CountrySafety::sole()->emergency_number)->toBe('000-FICTIONAL');
    $this->actingAs(staff(Role::Moderator))->get('/admin/reports')->assertSee('000-FICTIONAL');
    $this->actingAs($this->admin)->get('/admin/team')->assertSee('Emergency details are incomplete for Testland');
});
