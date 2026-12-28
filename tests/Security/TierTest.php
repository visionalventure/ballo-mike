<?php

use App\Domain\Identity\Role;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\ProfileStatus;
use App\Domain\Tiers\Actions\AssignTier;
use App\Domain\Tiers\Models\ListingTier;
use App\Domain\Tiers\Models\TierAssignment;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    $this->country = openCountry();
    $this->tier = tier($this->country, 'VIP', 20);
});

function tier($country, string $name, int $rank, ?int $max = null, bool $enabled = true): ListingTier
{
    return ListingTier::create(['country_id' => $country->id, 'name' => $name, 'rank' => $rank, 'max_active' => $max, 'enabled' => $enabled]);
}

function feature(Profile $profile, ListingTier $tier, int $days = 30): TierAssignment
{
    return app(AssignTier::class)($profile, $tier, staff(), $days, 'Fictional reason.');
}

function order(string $url): array
{
    return test()->get($url)->assertOk()->viewData('listings')->pluck('id')->all();
}

it('places featured listings first until the placement ends', function () {
    $older = published($this->country);
    $this->travel(1)->minutes();
    $newer = published($this->country);
    feature($older, $this->tier, days: 2);

    expect(order('/browse?country=ZZ'))->toBe([$older->id, $newer->id])
        ->and(order('/browse'))->toBe([$newer->id, $older->id]); // ranks only mean something inside a country
    $this->get('/')->assertSee('Featured · VIP')->assertSee('Featured listings are placed higher');

    $this->travel(3)->days();
    expect(order('/browse?country=ZZ'))->toBe([$newer->id, $older->id]);
    $this->get('/')->assertDontSee('Featured');
});

it('orders tiers by rank', function () {
    $vip = published($this->country);
    $top = published($this->country);
    feature($top, tier($this->country, 'VVIP', 30));
    feature($vip, $this->tier);

    expect(order('/browse?country=ZZ'))->toBe([$top->id, $vip->id]);
});

it('never makes a hidden listing visible', function () {
    $profile = published($this->country);
    feature($profile, $this->tier);
    move($profile, ProfileStatus::Suspended, staff(), 'Fictional reason.');

    expect(order('/browse?country=ZZ'))->toBe([]);
    $this->get('/')->assertDontSee($profile->display_name);
    expect(fn () => feature($profile->fresh(), $this->tier))->toThrow(ValidationException::class);
});

it('keeps a tier inside its country', function () {
    $other = tier(openCountry('YY', 'Otherland'), 'VIP', 20);
    $profile = published($this->country);

    expect(fn () => feature($profile, $other))->toThrow(ValidationException::class);
    expect(fn () => TierAssignment::create(['profile_id' => $profile->id, 'tier_id' => $other->id, 'country_id' => $this->country->id,
        'starts_at' => now(), 'ends_at' => now()->addDay(), 'reason' => 'x']))->toThrow(QueryException::class);
});

it('holds to the number of places, and gives a listing one tier at a time', function () {
    $limited = tier($this->country, 'VVIP', 30, max: 1);
    $first = published($this->country);
    $second = published($this->country);
    feature($first, $limited);

    expect(fn () => feature($second, $limited))->toThrow(ValidationException::class);
    feature($first, $limited); // renewing its own place is not a second place
    feature($first, $this->tier);
    feature($second, $limited);

    expect(TierAssignment::query()->current()->where('profile_id', $first->id)->count())->toBe(1)
        ->and(TierAssignment::query()->current()->count())->toBe(2);
});

it('lets only permitted staff manage tiers, and never their own listing', function () {
    $profile = published($this->country);
    $url = "/admin/tiers/{$this->country->id}";

    $this->actingAs(staff(Role::Moderator))->get($url)->assertForbidden();
    $this->actingAs($profile->owner)->post("{$url}/assignments", [])->assertNotFound();

    $admin = staff();
    $this->actingAs($admin)->get($url)->assertOk();
    $this->actingAs($admin)->post("{$url}/assignments", [
        'listing' => route('listing', $profile->slug), 'tier_id' => $this->tier->id, 'days' => 30, 'reason' => 'Fictional.',
    ])->assertSessionHasNoErrors();
    $assignment = TierAssignment::sole();
    $this->actingAs($admin)->delete("{$url}/assignments/{$assignment->id}")->assertRedirect();
    expect(TierAssignment::query()->current()->count())->toBe(0);

    $profile->owner->assignRole(Role::SuperAdmin->value);
    expect(fn () => app(AssignTier::class)($profile, $this->tier, $profile->owner, 30, 'x'))->toThrow(HttpException::class);
});

it('shows the owner their placement', function () {
    $profile = published($this->country);
    feature($profile, $this->tier);

    $this->actingAs($profile->owner)->get("/account/listings/{$profile->id}/edit")->assertSee('Featured as')->assertSee('VIP');
});

it('adds tiers switched off', function () {
    $this->actingAs(staff())->post("/admin/tiers/{$this->country->id}", ['name' => 'Premium', 'rank' => 10])->assertSessionHasNoErrors();

    expect(ListingTier::where('name', 'Premium')->sole()->enabled)->toBeFalse();
});
