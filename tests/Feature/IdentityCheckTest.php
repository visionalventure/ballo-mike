<?php

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Role;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Verification\Models\Verification;
use App\Domain\Verification\Models\VerificationRequest;
use App\Domain\Verification\Notifications\IdentityCheckDecided;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Notification::fake();
    $this->country = openCountry();
    $this->person = User::factory()->create();
    $this->person->forceFill(['country_id' => $this->country->id])->save();
    $this->reviewer = staff(Role::VerificationSpecialist);
});

function documents(): array
{
    return [
        'id_front' => UploadedFile::fake()->image('front.jpg', 800, 500),
        'photo_with_id' => UploadedFile::fake()->image('me.png', 600, 800),
        'consent' => '1',
    ];
}

function submitted(): VerificationRequest
{
    test()->actingAs(test()->person)->post('/account/verification', documents())->assertSessionHasNoErrors();

    return VerificationRequest::sole();
}

function decide(VerificationRequest $check, array $data)
{
    return test()->actingAs(test()->reviewer)->post("/admin/verifications/{$check->id}", $data);
}

it('lets an unapproved account draft but not send for review or register an agency', function () {
    $this->actingAs($this->person)->post('/account/listings', ['country_id' => $this->country->id, 'display_name' => 'A'])->assertSessionHasNoErrors();
    $profile = Profile::sole();

    $this->post("/account/listings/{$profile->id}/status", ['to' => 'pending_review', 'version' => 1])->assertSessionHasErrors('status');
    $this->post('/account/agency', ['country_id' => $this->country->id, 'name' => 'B'])->assertSessionHasErrors('name');
});

it('stores documents encrypted and unreadable as pictures', function () {
    $check = submitted();

    expect($check->documents)->toHaveKeys(['id_front', 'photo_with_id']);
    foreach ($check->documents as $path) {
        expect(@getimagesizefromstring(Storage::disk('local')->get($path)))->toBeFalse();
    }
});

it('refuses other files, missing consent and a second pending request', function () {
    $this->actingAs($this->person);
    $this->post('/account/verification', [...documents(), 'id_front' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('id_front');
    $this->post('/account/verification', [...documents(), 'consent' => null])->assertSessionHasErrors('consent');
    $this->post('/account/verification', [...documents(), 'photo_with_id' => null])->assertSessionHasErrors('photo_with_id');

    submitted();
    $this->post('/account/verification', documents())->assertSessionHasErrors('id_front');
    expect(Storage::disk('local')->files('identity'))->toHaveCount(2);
});

it('shows documents only to checking staff, and records each view', function () {
    $check = submitted();
    $url = "/admin/verifications/{$check->id}/documents/id_front";

    $this->actingAs($this->person)->get($url)->assertNotFound(); // the backend does not admit it exists
    $this->actingAs(staff(Role::Moderator))->get($url)->assertForbidden();
    $response = $this->actingAs($this->reviewer)->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and(AuditLog::where('action', 'verification.document_viewed')->count())->toBe(1);
});

it('approves the account, keeps no date of birth and deletes the images', function () {
    $check = submitted();

    decide($check, ['decision' => 'approve', 'born_on' => today()->subYears(30)->toDateString()])->assertSessionHasNoErrors();

    expect($this->person->isApproved())->toBeTrue()
        ->and(Verification::where('type', 'age')->value('verified_age_over'))->toBe(25)
        ->and($check->fresh()->documents)->toBe([])
        ->and(Storage::disk('local')->files('identity'))->toBe([]);
    Notification::assertSentTo($this->person, IdentityCheckDecided::class);
    $this->actingAs($this->person)->post('/account/listings', ['country_id' => $this->country->id, 'display_name' => 'A'])->assertSessionHasNoErrors();
});

it('cannot approve someone under age, and can suspend them', function () {
    $check = submitted();

    decide($check, ['decision' => 'approve', 'born_on' => today()->subYears(17)->toDateString()])->assertSessionHasErrors('born_on');
    expect($this->person->isApproved())->toBeFalse()->and($check->fresh()->status)->toBe('pending');

    decide($check, ['decision' => 'under_age'])->assertSessionHasNoErrors();

    expect($this->person->fresh()->isSuspended())->toBeTrue()->and(Storage::disk('local')->files('identity'))->toBe([]);
});

it('tells the person why they were rejected and lets them try again', function () {
    decide(submitted(), ['decision' => 'reject', 'reason' => 'The photo is blurred.'])->assertSessionHasNoErrors();

    $this->actingAs($this->person)->get('/account/verification')->assertSee('The photo is blurred.');
    $this->post('/account/verification', documents())->assertSessionHasNoErrors();
});

it('will not let staff approve themselves or decide twice', function () {
    $check = submitted();
    decide($check, ['decision' => 'reject', 'reason' => 'No.']);
    decide($check, ['decision' => 'approve', 'born_on' => '1990-01-01'])->assertSessionHasErrors('status');

    $this->actingAs($this->reviewer)->post('/account/verification', documents());
    $own = VerificationRequest::where('user_id', $this->reviewer->id)->sole();
    decide($own, ['decision' => 'approve', 'born_on' => '1990-01-01'])->assertForbidden();
});

it('deletes images that were never checked', function () {
    $check = submitted();
    $this->travel(31)->days();

    $this->artisan('verification:purge')->assertSuccessful();

    expect($check->fresh()->status)->toBe('withdrawn')->and(Storage::disk('local')->files('identity'))->toBe([]);
});
