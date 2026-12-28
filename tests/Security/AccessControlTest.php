<?php

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Role;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

it('sends guests to sign in', function (string $url) {
    $this->get($url)->assertRedirect('/login');
})->with(['/account', '/account/security', '/admin', '/admin/countries']);

it('hides the admin area from non-staff, even with two-factor on', function (Role $role) {
    $this->actingAs(User::factory()->withTwoFactor()->role($role)->create());

    $this->get('/admin')->assertNotFound();
    $this->post('/admin/countries', ['name' => 'X', 'iso_code' => 'ZZ', 'currency_code' => 'XTS'])->assertNotFound();
})->with([Role::RegisteredUser, Role::ListingOwner, Role::AgencyOwner, Role::AgencyManager]);

it('makes two-factor mandatory for staff', function (Role $role) {
    $this->actingAs(User::factory()->role($role)->create());

    $this->get('/admin')->assertRedirect('/account/security');
})->with([Role::SuperAdmin, Role::Moderator, Role::VerificationSpecialist, Role::FinanceAdmin]);

it('keeps other staff away from countries, categories, audit and queues', function (Role $role) {
    $this->actingAs(staff($role));
    $this->withSession(['auth.password_confirmed_at' => time()]);
    $country = country();

    $this->get('/admin')->assertOk()->assertDontSee('Countries entered');
    $this->get('/admin/countries')->assertForbidden();
    $this->put("/admin/countries/{$country->id}", approvedRules())->assertForbidden();
    $this->post("/admin/countries/{$country->id}/categories", ['name' => 'X'])->assertForbidden();
    $this->get('/admin/audit')->assertForbidden();
    expect(Gate::forUser(auth()->user())->allows('viewHorizon'))->toBeFalse();
})->with([Role::Moderator, Role::VerificationSpecialist, Role::FinanceAdmin]);

it('guards the queue dashboard', function () {
    $this->get('/horizon')->assertForbidden();
    expect(Gate::forUser(staff())->allows('viewHorizon'))->toBeTrue()
        ->and(Gate::forUser(User::factory()->role(Role::SuperAdmin)->create())->allows('viewHorizon'))->toBeFalse();
});

it('refuses at database level to open an unapproved country', function () {
    $country = country();

    expect(fn () => DB::table('jurisdiction_rules')->where('country_id', $country->id)->update(['enabled' => true]))
        ->toThrow(QueryException::class, 'jurisdiction_enable_check');
});

it('keeps the audit trail append-only', function (string $operation) {
    app(RecordAudit::class)('test.event');

    expect(fn () => $operation === 'update'
        ? DB::table('audit_logs')->update(['action' => 'rewritten'])
        : DB::table('audit_logs')->delete())
        ->toThrow(QueryException::class, 'append-only');
})->with(['update', 'delete']);

it('sends security headers and never caches signed-in pages', function () {
    $response = $this->get('/');
    $response->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Content-Security-Policy'))->toContain("script-src 'self'")->not->toContain('unsafe');

    expect($this->actingAs(User::factory()->create())->get('/account')->headers->get('Cache-Control'))->toContain('no-store');
    expect($this->get('https://localhost/')->headers->get('Strict-Transport-Security'))->toContain('max-age');
});

it('never serialises secrets', function () {
    $user = User::factory()->withTwoFactor()->create();

    expect($user->toArray())->not->toHaveKeys(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes']);
});

it('creates super administrators only from the console', function () {
    $this->artisan('app:make-super-admin', ['email' => 'Root@Example.com'])
        ->expectsQuestion('Password (12 characters or more)', 'a-long-enough-passphrase')
        ->expectsQuestion('Repeat password', 'a-long-enough-passphrase')
        ->assertSuccessful();

    expect(User::sole()->hasRole(Role::SuperAdmin->value))->toBeTrue();
});
