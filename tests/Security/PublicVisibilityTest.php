<?php

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Role;
use App\Domain\Profiles\Actions\UpdateProfile;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\ProfileStatus;
use App\Domain\Verification\Models\Verification;

beforeEach(fn () => $this->country = openCountry());

function expectHidden(Profile $profile): void
{
    expect(Profile::query()->visibleToPublic()->count())->toBe(0);
    test()->get("/listings/{$profile->slug}")->assertNotFound();
    test()->post("/listings/{$profile->slug}/contact")->assertNotFound();
    test()->get('/sitemap.xml')->assertDontSee($profile->slug);
    test()->get('/browse')->assertDontSee($profile->display_name);
    test()->get('/')->assertDontSee($profile->display_name);
}

it('shows a published listing everywhere it should', function () {
    $profile = published($this->country);

    foreach (['/', '/browse', '/in/zz', '/in/zz/sample-city', "/listings/{$profile->slug}"] as $url) {
        $this->get($url)->assertOk()->assertSee($profile->display_name);
    }
    $this->get('/sitemap.xml')->assertSee($profile->slug);
    $this->get('/browse?country=ZZ&category=sample&type=individual')->assertSee($profile->display_name);
    $this->get('/browse?country=ZZ&type=agency')->assertDontSee($profile->display_name);
});

it('hides a listing the moment any condition lapses', function (Closure $break) {
    $profile = published($this->country);

    $break($profile, $this);

    expectHidden($profile);
})->with([
    'country disabled' => [fn (Profile $p) => $p->country->rule->update(['enabled' => false])],
    'legal review overdue' => [fn (Profile $p) => $p->country->rule->update(['next_review_on' => today()->subDay()])],
    'identity revoked' => [fn (Profile $p) => Verification::where('type', 'identity')->update(['status' => 'revoked'])],
    'age check expired' => [fn (Profile $p) => Verification::where('type', 'age')->update(['expires_at' => now()->subMinute()])],
    'minimum age raised' => [fn (Profile $p) => $p->country->rule->update(['minimum_age' => 21])],
    'new check required' => [fn (Profile $p) => $p->country->rule->update(['required_verifications' => ['age', 'identity', 'listing']])],
    'owner suspended' => [fn (Profile $p) => $p->owner->forceFill(['suspended_at' => now()])->save()],
    'gender option switched off' => [fn (Profile $p) => $p->gender()->update(['enabled' => false])],
    'listing deleted' => [fn (Profile $p) => $p->delete()],
]);

it('keeps private data out of public pages until asked, and then only what was opted in', function () {
    $profile = published($this->country);
    app(UpdateProfile::class)($profile, $profile->owner, [
        'display_name' => $profile->display_name, 'description' => 'Text', 'rates' => [],
        'city_id' => $profile->cities()->sole()->id, 'service_ids' => [$profile->services()->sole()->id],
        'contacts' => ['phone' => ['value' => '+000 555 0111', 'is_public' => true], 'email' => ['value' => 'private@example.test', 'is_public' => false]],
    ], $profile->version);
    // Editing sent it to review; approve and publish again.
    move($profile, ProfileStatus::Approved, staff(Role::Moderator));
    move($profile, ProfileStatus::Published, $profile->owner);

    $this->get("/listings/{$profile->slug}")->assertOk()
        ->assertDontSee('555 0111')->assertDontSee('private@example.test')->assertDontSee($profile->owner->email)->assertDontSee($profile->owner->name);
    $response = $this->post("/listings/{$profile->slug}/contact")->assertOk()->assertSee('555 0111')->assertDontSee('private@example.test');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('rate limits contact requests', function () {
    $profile = published($this->country);
    foreach (range(1, 5) as $i) {
        $this->post("/listings/{$profile->slug}/contact");
    }

    $this->post("/listings/{$profile->slug}/contact")->assertTooManyRequests();
});

it('keeps drafts away from other accounts and non-moderating staff', function () {
    $profile = listing($this->country);

    foreach ([User::factory()->create(), staff(Role::FinanceAdmin), staff(Role::VerificationSpecialist)] as $user) {
        $this->actingAs($user);
        $this->get("/account/listings/{$profile->id}/edit")->assertNotFound();
        $this->get("/account/listings/{$profile->id}/preview")->assertStatus(404);
        $this->post("/account/listings/{$profile->id}/status", ['to' => 'pending_review', 'version' => 1])->assertNotFound();
    }
    $this->actingAs(staff(Role::FinanceAdmin))->get('/admin/reviews')->assertForbidden();
});

it('shows operator pages only once published and records consent', function () {
    $this->actingAs(staff());
    $this->withSession(['auth.password_confirmed_at' => time()]);
    $this->put('/admin/pages/terms', ['body' => 'Fictional terms.'])->assertRedirect();
    auth()->logout();
    $this->get('/pages/terms')->assertNotFound();

    $this->actingAs(staff())->withSession(['auth.password_confirmed_at' => time()])->put('/admin/pages/terms', ['body' => 'Fictional terms.', 'published' => '1']);
    auth()->logout();
    $this->get('/pages/terms')->assertOk()->assertSee('Fictional terms.');

    $signup = ['country_id' => $this->country->id, 'whatsapp_number' => '+15550100123', 'name' => 'Sam', 'email' => 'new@example.test', 'adult' => '1', 'password' => 'correct-horse-battery'];
    $this->post('/register/browse', $signup)->assertSessionHasErrors('terms');
    $this->post('/register/browse', [...$signup, 'terms' => '1'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('consent_logs', ['document' => 'terms', 'version' => 1]);
});

it('adds places only within the right country', function () {
    $other = openCountry('ZY', 'Otherland');
    $this->actingAs(staff());
    $region = $this->country->regions()->sole();

    $this->post("/admin/countries/{$this->country->id}/regions/{$region->id}/cities", ['cities' => "Alpha\nBeta\nAlpha\n"])->assertSessionHasNoErrors();
    expect($this->country->cities()->count())->toBe(3);

    $this->post("/admin/countries/{$other->id}/regions/{$region->id}/cities", ['cities' => 'Gamma'])->assertNotFound();
    $this->get("/admin/countries/{$this->country->id}/places")->assertOk()->assertSee('Alpha');
    $this->get("/admin/countries/{$this->country->id}")->assertOk()->assertSee('Sample service');
});

it('offers contact from a card without printing it', function () {
    $profile = published($this->country);
    $profile->contacts()->updateOrCreate(['method' => 'phone'], ['value' => '+15550100123', 'is_public' => true]);

    foreach (['/', '/browse?country=ZZ'] as $url) {
        $this->get($url)->assertOk()->assertSee('Show contact')->assertSee('Sample City')->assertDontSee('+15550100123');
    }
});
