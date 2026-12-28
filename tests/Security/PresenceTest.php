<?php

use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\ProfileStatus;

beforeEach(fn () => $this->country = openCountry());

/** The owner switches the setting and is then signed out of the test client, not of the site. */
function showOnline(Profile $profile, bool $show = true): void
{
    test()->actingAs($profile->owner)->post("/account/listings/{$profile->id}/online", ['show' => $show ? 1 : 0])->assertRedirect();
    app('auth')->forgetGuards();
}

function onlineNames(): array
{
    return test()->get('/')->assertOk()->viewData('online')->pluck('id')->all();
}

it('records and shows nothing until the listed person turns it on', function () {
    $profile = published($this->country);
    $this->actingAs($profile->owner)->get('/account/listings')->assertOk();
    app('auth')->forgetGuards();

    expect($profile->owner->fresh()->last_seen_at)->toBeNull()->and(onlineNames())->toBe([]);
    $this->get('/browse?country=ZZ')->assertDontSee('</span>Online</span>', false);

    showOnline($profile);

    expect(onlineNames())->toBe([$profile->id]);
    $this->get('/')->assertSee('Online now')->assertDontSee($profile->owner->fresh()->last_seen_at->format('H:i'));
});

it('drops people who have been away, and brings them back when they return', function () {
    $profile = published($this->country);
    showOnline($profile);

    $this->travel(16)->minutes();
    expect(onlineNames())->toBe([]);
    expect($this->get('/browse?country=ZZ&online=1')->viewData('listings')->total())->toBe(0);

    $this->actingAs($profile->owner->fresh())->get('/account/listings');
    app('auth')->forgetGuards();
    expect(onlineNames())->toBe([$profile->id]);
});

it('forgets the person on sign out and on opting out', function () {
    $profile = published($this->country);
    showOnline($profile);
    $this->actingAs($profile->owner)->post('/logout');
    expect($profile->owner->fresh()->last_seen_at)->toBeNull()->and(onlineNames())->toBe([]);

    showOnline($profile);
    showOnline($profile, false);
    expect($profile->owner->fresh()->last_seen_at)->toBeNull()->and(onlineNames())->toBe([]);
});

it('lets nobody else switch it, and never lists a hidden listing', function () {
    $profile = published($this->country);
    $this->actingAs(staff())->post("/account/listings/{$profile->id}/online", ['show' => 1])->assertNotFound();
    expect($profile->fresh()->show_online)->toBeFalse();
    app('auth')->forgetGuards();

    showOnline($profile);
    move($profile->fresh(), ProfileStatus::Suspended, staff(), 'Fictional reason.');
    expect(onlineNames())->toBe([]);
});
