<?php

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Role;
use App\Domain\Media\Models\Media;
use App\Domain\Profiles\Actions\UpdateProfile;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\ProfileStatus;
use App\Domain\Safety\Actions\ResolveReports;
use App\Domain\Safety\Models\Report;
use App\Domain\Safety\Notifications\UrgentReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    Notification::fake();
    $this->country = openCountry();
});

function fileReport(Profile $profile, string $reason, array $extra = [])
{
    return test()->post("/listings/{$profile->slug}/report", ['reason' => $reason] + $extra);
}

function decideReports(Profile $profile, string $outcome, $moderator = null)
{
    return test()->actingAs($moderator ?? staff(Role::Moderator))
        ->post("/admin/reports/{$profile->id}", ['outcome' => $outcome, 'reason' => 'Fictional reason.']);
}

it('hides a listing at once on a serious report from someone with no account', function (string $reason) {
    $profile = published($this->country);
    $moderator = staff(Role::Moderator);
    $this->get("/listings/{$profile->slug}")->assertSee('Report this listing');

    fileReport($profile, $reason)->assertRedirect('/safety');

    $this->get("/listings/{$profile->slug}")->assertNotFound();
    $this->get('/browse')->assertDontSee($profile->display_name);
    Notification::assertSentTo($moderator, UrgentReport::class);
    $this->actingAs($profile->owner)->get("/account/listings/{$profile->id}/edit")->assertSee('safety concern');
})->with(['underage', 'forced', 'not_consented']);

it('queues a lesser report without hiding anything', function () {
    $profile = published($this->country);

    fileReport($profile, 'fake', ['details' => 'Fictional details.', 'reporter_email' => 'someone@example.test']);

    $this->get("/listings/{$profile->slug}")->assertOk();
    Notification::assertNotSentTo(User::permission('listings.moderate')->get(), UrgentReport::class);
    expect(DB::table('reports')->value('reporter_email'))->not->toContain('example.test');
    $this->actingAs(staff(Role::Moderator))->get('/admin/reports')->assertSee('Fictional details.')->assertSee('someone@example.test');
});

it('restores a cleared listing, forgets the reporter, and will not hide it again at once', function () {
    $profile = published($this->country);
    fileReport($profile, 'underage', ['reporter_email' => 'someone@example.test']);

    decideReports($profile, 'dismissed')->assertSessionHasNoErrors();
    app('auth')->forgetGuards();

    $this->get("/listings/{$profile->slug}")->assertOk();
    expect(Report::sole()->reporter_email)->toBeNull();

    fileReport($profile, 'underage');
    $this->get("/listings/{$profile->slug}")->assertOk();
    expect(Report::whereNull('resolved_at')->count())->toBe(1);
});

it('takes a listing down with a reason its owner can read', function () {
    $profile = published($this->country);
    fileReport($profile, 'fake');
    fileReport($profile, 'other');

    decideReports($profile, 'removed')->assertSessionHasNoErrors();

    expect($profile->fresh()->status)->toBe(ProfileStatus::Suspended)
        ->and($profile->fresh()->status_reason)->toBe('Fictional reason.')
        ->and(Report::whereNull('resolved_at')->count())->toBe(0);
});

it('closes the account and keeps the photos where nobody can view them', function () {
    $profile = published($this->country);
    $media = Media::create(['profile_id' => $profile->id, 'uploaded_by' => $profile->owner_id, 'sha256' => str_repeat('a', 64)]);
    $media->forceFill(['status' => 'approved', 'owner_approved_at' => now()])->save();
    fileReport($profile, 'forced');

    decideReports($profile, 'account_closed')->assertSessionHasNoErrors();

    expect($media->fresh()->status)->toBe('held')
        ->and($profile->owner->fresh()->isSuspended())->toBeTrue()
        ->and($profile->fresh()->hidden_at)->not->toBeNull();
});

it('lets only moderators see and decide reports, never about themselves', function () {
    $profile = published($this->country);
    fileReport($profile, 'fake');

    $this->actingAs($profile->owner)->get('/admin/reports')->assertNotFound();
    $this->actingAs(staff(Role::VerificationSpecialist))->get('/admin/reports')->assertForbidden();
    $profile->owner->assignRole(Role::Moderator->value);
    $this->actingAs($profile->owner->fresh())->withSession(['auth.password_confirmed_at' => time()]);
    expect(fn () => app(ResolveReports::class)($profile, $profile->owner, 'dismissed', null))
        ->toThrow(HttpException::class);
});

it('limits how fast one address can report, and rejects made-up reasons', function () {
    $profile = published($this->country);
    fileReport($profile, 'nonsense')->assertSessionHasErrors('reason');

    foreach (range(1, 4) as $i) {
        fileReport($profile, 'other')->assertRedirect();
    }

    fileReport($profile, 'other')->assertTooManyRequests();
});

it('will not let a reported owner change or delete what was reported', function () {
    $profile = published($this->country);
    $media = Media::create(['profile_id' => $profile->id, 'uploaded_by' => $profile->owner_id, 'sha256' => str_repeat('b', 64)]);
    $media->forceFill(['status' => 'approved', 'owner_approved_at' => now()])->save();
    fileReport($profile, 'underage');
    $profile->refresh();

    $this->actingAs($profile->owner)->delete("/account/listings/{$profile->id}/photos/{$media->id}")->assertSessionHasErrors('photo');
    expect($media->fresh()->status)->toBe('approved')
        ->and(fn () => app(UpdateProfile::class)($profile, $profile->owner,
            ['display_name' => 'Changed'], $profile->version))->toThrow(ValidationException::class);
});

it('keeps the reporter\'s email only when the account is closed', function () {
    $profile = published($this->country);
    fileReport($profile, 'forced', ['reporter_email' => 'someone@example.test']);

    decideReports($profile, 'account_closed');

    expect(Report::sole()->reporter_email)->toBe('someone@example.test');
});
