<?php

use App\Domain\Identity\Models\User;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\ProfileStatus;
use App\Domain\Search\Models\SavedSearch;
use App\Domain\Search\Notifications\NewMatches;
use App\Domain\Search\SearchIndex;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

// These run against a real Meilisearch, each in its own index.
beforeEach(function () {
    config(['search' => array_merge((array) config('search'), [
        'enabled' => true, 'wait' => true, 'host' => 'http://127.0.0.1:7700',
        'key' => 'local-test-master-key', 'index' => 'test_'.Str::random(12),
    ])]);
    app(SearchIndex::class)->configure();
    $this->country = openCountry();
});

afterEach(fn () => app(SearchIndex::class)->drop());

function named(string $name, $country, ?int $price = null): Profile
{
    $profile = published($country);
    $profile->display_name = $name;
    $profile->description = 'A fictional description.';
    $profile->save();

    if ($price) {
        $profile->rates()->create(['label' => 'One hour', 'amount_minor' => $price, 'currency_code' => $country->currency_code]);
    }

    return $profile;
}

function results(array $query): array
{
    $response = test()->get('/browse?'.http_build_query($query))->assertOk();

    return $response->viewData('listings')->pluck('display_name')->all();
}

it('finds listings despite a typo, by name, place and service', function () {
    named('Marigold Fictional', $this->country);
    named('Juniper Example', $this->country);

    expect(results(['q' => 'Marigld']))->toBe(['Marigold Fictional'])
        ->and(results(['q' => 'sample city']))->toHaveCount(2)
        ->and(results(['q' => 'Sample service']))->toHaveCount(2)
        ->and(results(['q' => 'Testland']))->toHaveCount(2)
        ->and(results(['q' => 'nothing-like-this']))->toBe([]);
});

it('keeps only public text in the index', function () {
    $profile = named('Marigold Fictional', $this->country);

    expect(array_keys(SearchIndex::document($profile->load(SearchIndex::RELATIONS))))
        ->toBe(['id', 'country_id', 'name', 'cities', 'regions', 'country', 'services', 'categories', 'description'])
        ->and(app(SearchIndex::class)->ids())->toBe([$profile->id]);
});

it('never indexes a draft', function () {
    listing($this->country);

    expect(app(SearchIndex::class)->ids())->toBe([]);
});

it('removes a listing as soon as it stops being public', function (Closure $takeDown) {
    $profile = named('Marigold Fictional', $this->country);

    $takeDown($profile);

    expect(app(SearchIndex::class)->ids())->toBe([])->and(results(['q' => 'Marigold']))->toBe([]);
})->with([
    'suspended listing' => [fn (Profile $p) => move($p, ProfileStatus::Suspended, staff(), 'Fictional reason.')],
    'deleted listing' => [fn (Profile $p) => $p->delete()],
    'suspended account' => [fn (Profile $p) => $p->owner->forceFill(['suspended_at' => now()])->save()],
    'closed country' => [fn (Profile $p) => $p->country->rule->update(['enabled' => false])],
]);

it('does not show a stale match even if the index was not told', function () {
    $profile = named('Marigold Fictional', $this->country);
    Profile::query()->whereKey($profile->id)->update(['status' => 'suspended']); // no model events

    expect(app(SearchIndex::class)->ids())->toBe([$profile->id])->and(results(['q' => 'Marigold']))->toBe([]);

    $this->artisan('search:sync');
    expect(app(SearchIndex::class)->ids())->toBe([]);
});

it('filters and sorts by price within a country', function () {
    named('Low Example', $this->country, 5000);
    named('High Example', $this->country, 20000);
    named('Unpriced Example', $this->country);

    expect(results(['country' => 'ZZ', 'price_min' => '100']))->toBe(['High Example'])
        ->and(results(['country' => 'ZZ', 'price_max' => '100']))->toBe(['Low Example'])
        ->and(results(['country' => 'ZZ', 'sort' => 'price_low']))->toBe(['Low Example', 'High Example', 'Unpriced Example'])
        ->and(results(['country' => 'ZZ', 'sort' => 'price_high']))->toBe(['High Example', 'Low Example', 'Unpriced Example'])
        ->and(results(['country' => 'ZZ', 'region' => 'north', 'category' => 'sample', 'gender' => 'female', 'since' => '7', 'type' => 'individual']))->toHaveCount(3)
        ->and(results(['country' => 'ZZ', 'type' => 'agency']))->toBe([]);
});

it('keeps countries apart and hides closed ones', function () {
    named('Marigold Fictional', $this->country);
    named('Marigold Elsewhere', openCountry('YY', 'Otherland'));

    expect(results(['q' => 'Marigold', 'country' => 'YY']))->toBe(['Marigold Elsewhere']);
    $this->country->rule->update(['enabled' => false]);
    $this->get('/browse?country=ZZ')->assertNotFound();
});

it('still searches, more simply, when the search service is down', function () {
    named('Marigold Fictional', $this->country);
    config(['search.host' => 'http://127.0.0.1:1']);

    $this->get('/browse?q=Marigold')->assertOk()->assertSee('Marigold Fictional')->assertSee('only exact words');
    config(['search.host' => 'http://127.0.0.1:7700']);
});

it('suggests only public names', function () {
    named('Marigold Fictional', $this->country);
    $draft = listing($this->country);
    $draft->forceFill(['display_name' => 'Marigold Draft'])->save();

    $this->getJson('/search/suggestions?q=Mari')->assertOk()->assertExactJson(['Marigold Fictional']);
    $this->getJson('/search/suggestions?q=Samp&country=ZZ')->assertJsonFragment(['Sample City']);
});

it('lets only its owner change a saved search', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/account/searches', ['name' => 'Mine', 'country' => 'ZZ', 'alerts' => '1'])->assertRedirect();
    $saved = SavedSearch::sole();
    expect($saved->filters)->toBe(['country' => 'ZZ']);

    $this->actingAs(User::factory()->create())->delete("/account/searches/{$saved->id}")->assertNotFound();
    $this->actingAs(User::factory()->create())->patch("/account/searches/{$saved->id}")->assertNotFound();
    expect($saved->fresh()->alerts)->toBeTrue();
});

it('emails only about results published since the last alert, without naming them', function () {
    Notification::fake();
    $user = User::factory()->create();
    named('Old Example', $this->country);
    $this->actingAs($user)->post('/account/searches', ['name' => 'Mine', 'country' => 'ZZ', 'alerts' => '1']);
    auth()->logout();

    $this->artisan('search:alerts');
    Notification::assertNotSentTo($user, NewMatches::class);

    $this->travel(1)->hours();
    named('New Example', $this->country);
    $this->artisan('search:alerts');
    $this->artisan('search:alerts');

    Notification::assertSentToTimes($user, NewMatches::class, 1);
    $mail = Notification::sent($user, NewMatches::class)->first()->toMail($user);
    expect(json_encode($mail->toArray()))->not->toContain('New Example');
});

it('stops alerts only from the signed link, and only when confirmed', function () {
    $saved = SavedSearch::create(['user_id' => User::factory()->create()->id, 'name' => 'x', 'filters' => [], 'alerts' => true, 'alerted_until' => now()]);
    $url = URL::signedRoute('alerts.stop', ['search' => $saved->id]);

    $this->post("/alerts/{$saved->id}/stop")->assertForbidden();
    $this->get($url)->assertOk();
    expect($saved->fresh()->alerts)->toBeTrue();
    $this->post($url)->assertRedirect();
    expect($saved->fresh()->alerts)->toBeFalse();
});
