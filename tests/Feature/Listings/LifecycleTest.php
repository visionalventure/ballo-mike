<?php

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Role;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\ProfileStatus;
use App\Domain\Verification\Models\Verification;
use Illuminate\Validation\ValidationException;

beforeEach(fn () => $this->country = openCountry());

it('takes a listing from draft to public and records each step', function () {
    $owner = member();
    $this->actingAs($owner)->post('/account/listings', ['country_id' => $this->country->id, 'display_name' => 'Alex Example'])->assertRedirect();

    $profile = Profile::sole();
    expect($profile->status)->toBe(ProfileStatus::Draft)->and($owner->fresh()->hasRole('listing_owner'))->toBeTrue();
    $profile->forceFill(['description' => 'Fictional.', 'gender_option_id' => $this->country->genders()->where('slug', 'female')->value('id')])->save();
    $profile->cities()->attach($this->country->cities()->sole()->id, ['country_id' => $this->country->id, 'is_primary' => true]);
    $profile->services()->attach($this->country->categories()->sole()->services()->sole()->id, ['country_id' => $this->country->id]);
    $status = fn (string $to) => $this->actingAs($owner)->post("/account/listings/{$profile->id}/status", ['to' => $to, 'version' => $profile->fresh()->version]);

    $status('pending_review')->assertSessionHasNoErrors();
    $this->get("/listings/{$profile->slug}")->assertNotFound();

    $this->actingAs(staff(Role::Moderator))
        ->post("/admin/reviews/{$profile->id}", ['to' => 'approved', 'version' => $profile->fresh()->version])->assertSessionHasNoErrors();

    Verification::query()->update(['status' => 'revoked']);
    $status('published')->assertSessionHasErrors('status'); // approval withdrawn since review
    Verification::query()->update(['status' => 'approved']);
    $status('published')->assertSessionHasNoErrors();

    $this->get("/listings/{$profile->slug}")->assertOk()->assertSee('Alex Example')->assertSee('Required checks complete');
    expect($profile->history()->pluck('to_status')->all())->toEqualCanonicalizing(['draft', 'pending_review', 'approved', 'published'])
        ->and(AuditLog::where('action', 'listing.published')->exists())->toBeTrue();
});

it('refuses to submit an incomplete listing', function () {
    $profile = listing($this->country);
    $profile->services()->detach();

    move($profile, ProfileStatus::PendingReview, $profile->owner);
})->throws(ValidationException::class, 'at least one service');

it('allows only listed transitions by the right actor', function (ProfileStatus $from, ProfileStatus $to, string $actor) {
    $profile = listing($this->country);
    verify($profile->owner);
    $profile->forceFill(['status' => $from])->save();
    $who = match ($actor) {
        'owner' => $profile->owner,
        'moderator' => staff(Role::Moderator),
        'stranger' => User::factory()->create(),
    };

    expect(fn () => move($profile, $to, $who, 'reason'))->toThrow(ValidationException::class)
        ->and($profile->fresh()->status)->toBe($from);
})->with([
    'owner cannot approve' => [ProfileStatus::PendingReview, ProfileStatus::Approved, 'owner'],
    'no skipping review' => [ProfileStatus::Draft, ProfileStatus::Published, 'owner'],
    'moderator cannot publish' => [ProfileStatus::Approved, ProfileStatus::Published, 'moderator'],
    'owner cannot lift a suspension' => [ProfileStatus::Suspended, ProfileStatus::Draft, 'owner'],
    'owner cannot archive out of suspension' => [ProfileStatus::Suspended, ProfileStatus::Archived, 'owner'],
    'stranger cannot submit' => [ProfileStatus::Draft, ProfileStatus::PendingReview, 'stranger'],
]);

it('needs a reason to reject or suspend and shows it to the owner', function () {
    $profile = listing($this->country);
    move($profile, ProfileStatus::PendingReview, $profile->owner);
    $moderator = staff(Role::Moderator);

    expect(fn () => move($profile, ProfileStatus::Rejected, $moderator))->toThrow(ValidationException::class);
    move($profile, ProfileStatus::Rejected, $moderator, 'Remove the phone number from the text.');

    $this->actingAs($profile->owner)->get("/account/listings/{$profile->id}/edit")->assertSee('Remove the phone number from the text.');
});

it('does not let staff moderate their own listing', function () {
    $moderator = staff(Role::Moderator);
    $profile = listing($this->country, $moderator);
    move($profile, ProfileStatus::PendingReview, $moderator);

    expect(fn () => move($profile, ProfileStatus::Approved, $moderator))->toThrow(ValidationException::class);
    $this->actingAs($moderator)->post("/admin/reviews/{$profile->id}", ['to' => 'approved', 'version' => 1])->assertForbidden();
});

it('refuses a decision on content the moderator has not seen', function () {
    $profile = listing($this->country);
    move($profile, ProfileStatus::PendingReview, $profile->owner);
    $profile->forceFill(['version' => 2])->save();

    $this->actingAs(staff(Role::Moderator))->post("/admin/reviews/{$profile->id}", ['to' => 'approved', 'version' => 1])
        ->assertSessionHasErrors('status');
    expect($profile->fresh()->status)->toBe(ProfileStatus::PendingReview);
});

it('sends a restored listing back through review', function () {
    $profile = published($this->country);
    $moderator = staff(Role::Moderator);
    move($profile, ProfileStatus::Suspended, $moderator, 'Under investigation.');
    $this->get("/listings/{$profile->slug}")->assertNotFound();

    move($profile, ProfileStatus::PendingReview, $moderator);

    expect($profile->fresh()->status)->toBe(ProfileStatus::PendingReview);
});

it('expires published listings on schedule', function () {
    $profile = published($this->country);
    $this->travel(91)->days();

    $this->artisan('listings:expire')->assertSuccessful();

    expect($profile->fresh()->status)->toBe(ProfileStatus::Expired);
});
