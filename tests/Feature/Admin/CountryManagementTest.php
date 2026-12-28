<?php

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Locations\Models\Country;
use App\Domain\Services\Models\ServiceCategory;

beforeEach(function () {
    $this->actingAs(staff());
    $this->withSession(['auth.password_confirmed_at' => time()]);
});

it('starts with no countries', function () {
    expect(Country::count())->toBe(0);
    $this->get('/')->assertSee('not open in any country yet');
});

it('adds a country as disabled and pending', function () {
    $this->post('/admin/countries', ['name' => 'Testland', 'iso_code' => 'zz', 'currency_code' => 'xts'])->assertRedirect();

    $country = Country::sole();
    expect($country->iso_code)->toBe('ZZ')
        ->and($country->rule->enabled)->toBeFalse()
        ->and($country->rule->legal_status)->toBe('pending')
        ->and(Country::query()->available()->count())->toBe(0)
        ->and(AuditLog::where('action', 'country.created')->exists())->toBeTrue();
});

it('rejects bad and duplicate countries', function () {
    country();

    $this->post('/admin/countries', ['name' => 'Again', 'iso_code' => 'ZZ', 'currency_code' => 'XTS'])->assertSessionHasErrors('iso_code');
    $this->post('/admin/countries', ['name' => 'Bad', 'iso_code' => 'ABC', 'currency_code' => '1'])
        ->assertSessionHasErrors(['iso_code', 'currency_code']);
});

it('opens a country only with a complete legal approval', function (array $missing) {
    $country = country();

    $this->put("/admin/countries/{$country->id}", approvedRules($missing))->assertSessionHasErrors(array_keys($missing));

    expect($country->rule->fresh()->enabled)->toBeFalse();
})->with([
    'not approved' => [['legal_status' => 'pending']],
    'no reference' => [['approval_reference' => null]],
    'no review date' => [['reviewed_on' => null]],
    'no next review' => [['next_review_on' => null]],
    'no policy version' => [['policy_version' => null]],
    'under age' => [['minimum_age' => 17]],
    'identity check removed' => [['required_verifications' => ['age']]],
]);

it('opens, closes and audits an approved country', function () {
    $country = country();

    $this->put("/admin/countries/{$country->id}", approvedRules())->assertSessionHasNoErrors();
    expect(Country::query()->available()->count())->toBe(1);
    $this->get('/')->assertSee('Testland');

    $this->put("/admin/countries/{$country->id}", approvedRules(['enabled' => false]))->assertSessionHasNoErrors();
    expect(Country::query()->available()->count())->toBe(0)
        ->and(AuditLog::where('action', 'like', 'jurisdiction.%')->orderBy('id')->pluck('action')->all())
        ->toBe(['jurisdiction.enabled', 'jurisdiction.disabled']);
});

it('closes a country when its legal review is overdue', function () {
    $country = country();
    $this->put("/admin/countries/{$country->id}", approvedRules());

    $this->travel(2)->years();

    expect(Country::query()->available()->count())->toBe(0);
});

it('requires password confirmation to change countries', function () {
    $country = country();
    $this->withSession(['auth.password_confirmed_at' => 0]);

    $this->put("/admin/countries/{$country->id}", approvedRules())->assertRedirect('/user/confirm-password');

    expect($country->rule->fresh()->enabled)->toBeFalse();
});

it('keeps categories separate per country', function () {
    $one = country();
    $two = country('ZY', 'Otherland');

    $this->post("/admin/countries/{$one->id}/categories", ['name' => 'Sample Category'])->assertSessionHasNoErrors();
    $this->post("/admin/countries/{$two->id}/categories", ['name' => 'Sample Category'])->assertSessionHasNoErrors();
    $this->post("/admin/countries/{$one->id}/categories", ['name' => 'Sample category'])->assertSessionHasErrors('slug');

    $category = $one->categories()->sole();
    expect($category->enabled)->toBeFalse();

    $this->patch("/admin/countries/{$two->id}/categories/{$category->id}")->assertNotFound();
    $this->patch("/admin/countries/{$one->id}/categories/{$category->id}")->assertRedirect();

    expect($category->fresh()->enabled)->toBeTrue()
        ->and(ServiceCategory::where('country_id', $two->id)->sole()->enabled)->toBeFalse();
});

it('renders the admin pages', function () {
    $country = country();

    foreach (['/admin', '/admin/audit', '/admin/countries', "/admin/countries/{$country->id}"] as $url) {
        $this->get($url)->assertOk();
    }
});
