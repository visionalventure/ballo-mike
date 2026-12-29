<?php

use App\Domain\Identity\Notifications\DecisionNotice;
use App\Domain\Identity\Notifications\WorkWaiting;
use App\Domain\Identity\Role;
use App\Domain\Profiles\ProfileStatus;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->country = openCountry();
});

it('tells the owner what staff decided, but not what they did themselves', function () {
    $profile = published($this->country);

    Notification::assertSentToTimes($profile->owner, DecisionNotice::class, 1); // approved; publishing was the owner

    move($profile, ProfileStatus::Suspended, staff(Role::Moderator), 'Fictional reason');
    Notification::assertSentTo($profile->owner, DecisionNotice::class,
        fn (DecisionNotice $n) => $n->subject === 'Your listing was suspended' && $n->shouldSend($profile->owner, 'mail'));
});

it('says nothing to an account that has been closed', function () {
    $profile = published($this->country);
    $profile->owner->forceFill(['suspended_at' => now()])->save();

    expect((new DecisionNotice('x', 'y'))->shouldSend($profile->owner, 'mail'))->toBeFalse();
});

it('reminds each staff member only of work they can do', function () {
    $moderator = staff(Role::Moderator);
    $checker = staff(Role::VerificationSpecialist);
    $profile = listing($this->country);
    move($profile, ProfileStatus::PendingReview, $profile->owner);

    $this->artisan('staff:remind')->assertSuccessful();

    Notification::assertSentTo($moderator, WorkWaiting::class, fn (WorkWaiting $n) => $n->counts === ['Listings awaiting review' => 1]);
    Notification::assertNotSentTo($checker, WorkWaiting::class);
    Notification::assertNotSentTo($profile->owner, WorkWaiting::class);
});
