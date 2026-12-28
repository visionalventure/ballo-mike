<?php

use App\Domain\Agencies\Actions\ManageAgency;
use App\Domain\Agencies\Models\Agency;
use App\Domain\Agencies\Models\AgencyInvitation;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Role;
use App\Domain\Profiles\Actions\UpdateProfile;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\ProfileStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Notification::fake();
    $this->country = openCountry();
    $this->boss = member();
    $this->agency = app(ManageAgency::class)->create($this->boss, $this->country, 'Sample Agency', 'Fictional.');
});

/** @return Model */
function affiliate(Agency $agency, $profile)
{
    if (! $profile->owner->isApproved()) {
        verify($profile->owner);
    }
    app(ManageAgency::class)->invite($agency, $profile->owner->email, 'listing');
    app(ManageAgency::class)->accept(AgencyInvitation::where('kind', 'listing')->latest()->first(), $profile->owner, $profile);

    return $profile->refresh();
}

it('lets a listing join only when its own person accepts', function () {
    $profile = listing($this->country);
    $this->actingAs($this->boss)->post("/account/agency/{$this->agency->id}/invitations", ['email' => $profile->owner->email, 'kind' => 'listing']);
    $invitation = AgencyInvitation::sole();
    verify($profile->owner);
    expect($profile->fresh()->agency_id)->toBeNull();

    $this->actingAs($this->boss)->post("/account/agency/invitations/{$invitation->id}", ['profile_id' => $profile->id])->assertNotFound();
    $this->actingAs($profile->owner)->post("/account/agency/invitations/{$invitation->id}", ['profile_id' => $profile->id])->assertRedirect();

    expect($profile->fresh()->agency_id)->toBe($this->agency->id);
});

it('confines managers to their own agency and keeps contacts with the listed person', function () {
    $profile = affiliate($this->agency, listing($this->country));
    $independent = listing($this->country);
    $manager = member();
    app(ManageAgency::class)->invite($this->agency, $manager->email, 'manager');
    app(ManageAgency::class)->accept(AgencyInvitation::where('kind', 'manager')->sole(), $manager, null);

    $this->actingAs($manager)->get("/account/listings/{$profile->id}/edit")->assertOk();
    $this->get("/account/listings/{$independent->id}/edit")->assertNotFound();
    $this->get("/account/listings/{$independent->id}/preview")->assertNotFound();
    $this->put("/account/agency/{$this->agency->id}", ['name' => 'Taken over'])->assertForbidden();

    app(UpdateProfile::class)($profile, $manager, [
        'display_name' => 'Renamed', 'service_ids' => [], 'rates' => [],
        'contacts' => ['phone' => ['value' => '+000 555 0199', 'is_public' => true]],
    ], $profile->version);

    expect($profile->fresh()->display_name)->toBe('Renamed')->and($profile->contacts()->count())->toBe(0);
});

it('never lets an agency publish for someone', function () {
    $this->agency->forceFill(['status' => 'approved'])->save();
    $profile = affiliate($this->agency, listing($this->country));
    move($profile, ProfileStatus::PendingReview, $this->boss);
    move($profile, ProfileStatus::Approved, staff(Role::Moderator));

    expect(fn () => move($profile, ProfileStatus::Published, $this->boss))->toThrow(ValidationException::class);
    move($profile, ProfileStatus::Published, $profile->owner);
    $this->get("/listings/{$profile->slug}")->assertOk()->assertSee('Sample Agency');
});

it('hides an agency and its listings when suspended, and leaving does not republish them', function () {
    $this->agency->forceFill(['status' => 'approved'])->save();
    $profile = published($this->country);
    affiliate($this->agency, $profile);
    $this->get("/agencies/{$this->agency->slug}")->assertOk();

    $this->agency->forceFill(['status' => 'suspended'])->save();
    $this->get("/agencies/{$this->agency->slug}")->assertNotFound();
    $this->get("/listings/{$profile->slug}")->assertNotFound();

    $this->actingAs($profile->owner)->delete("/account/listings/{$profile->id}/agency")->assertRedirect();

    expect($profile->fresh()->agency_id)->toBeNull()->and($profile->fresh()->status)->toBe(ProfileStatus::Approved);
    $this->get("/listings/{$profile->slug}")->assertNotFound();
});

it('requires moderator approval before an agency is public', function () {
    $this->get("/agencies/{$this->agency->slug}")->assertNotFound();

    $this->actingAs(staff(Role::Moderator))
        ->post("/admin/agencies/{$this->agency->id}/decision", ['to' => 'approved', 'version' => 1])->assertSessionHasNoErrors();

    $this->get("/agencies/{$this->agency->slug}")->assertOk();
});

it('turns what an agency prepared into the person\'s own private draft', function () {
    $person = User::factory()->create();
    $city = $this->country->cities()->sole()->id;
    $this->actingAs($this->boss)->post("/account/agency/{$this->agency->id}/invitations", [
        'email' => $person->email, 'kind' => 'listing', 'display_name' => 'Prepared Name', 'city_id' => $city, 'description' => 'Fictional.',
    ])->assertSessionHasNoErrors();
    $invitation = AgencyInvitation::sole();
    expect(Profile::count())->toBe(0);

    $this->actingAs($person)->post("/account/agency/invitations/{$invitation->id}")->assertSessionHasErrors('profile_id'); // no ID check yet
    verify($person);
    $this->post("/account/agency/invitations/{$invitation->id}")->assertSessionHasNoErrors();

    $profile = Profile::sole();
    expect($profile->owner_id)->toBe($person->id)->and($profile->agency_id)->toBe($this->agency->id)
        ->and($profile->status)->toBe(ProfileStatus::Draft)->and($profile->description)->toBe('Fictional.');
});
