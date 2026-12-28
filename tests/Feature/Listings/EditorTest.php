<?php

use App\Domain\Identity\Models\User;
use App\Domain\Profiles\Actions\UpdateProfile;
use App\Domain\Profiles\Money;
use App\Domain\Profiles\ProfileStatus;
use App\Livewire\Account\ListingEditor;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(fn () => $this->country = openCountry());

function input(array $overrides = []): array
{
    return array_merge(['display_name' => 'New name', 'description' => 'New text', 'service_ids' => [], 'rates' => []], $overrides);
}

it('autosaves a draft', function () {
    $profile = listing($this->country);

    Livewire::actingAs($profile->owner)->test(ListingEditor::class, ['profile' => $profile])
        ->set('display_name', 'Typed name')->assertHasNoErrors();

    expect($profile->fresh()->display_name)->toBe('Typed name')->and($profile->fresh()->version)->toBe(2);
});

it('does not let one editor silently overwrite another', function () {
    $profile = listing($this->country);
    $first = Livewire::actingAs($profile->owner)->test(ListingEditor::class, ['profile' => $profile]);
    $second = Livewire::actingAs($profile->owner)->test(ListingEditor::class, ['profile' => $profile]);

    $first->set('display_name', 'First');
    $second->set('display_name', 'Second')->assertHasErrors('version');

    expect($profile->fresh()->display_name)->toBe('First');
});

it('does not autosave a published listing, and hides it when saved explicitly', function () {
    $profile = published($this->country);
    $editor = Livewire::actingAs($profile->owner)->test(ListingEditor::class, ['profile' => $profile])->set('display_name', 'Changed');
    expect($profile->fresh()->display_name)->not->toBe('Changed');

    $editor->call('save')->assertHasNoErrors();

    expect($profile->fresh()->status)->toBe(ProfileStatus::PendingReview);
    $this->get("/listings/{$profile->slug}")->assertNotFound();
});

it('refuses cities and services from another country, in code and in the database', function () {
    $other = openCountry('ZY', 'Otherland');
    $profile = listing($this->country);
    $foreignCity = $other->cities()->sole()->id;
    $foreignService = $other->categories()->sole()->services()->sole()->id;
    $update = fn (array $data) => app(UpdateProfile::class)($profile, $profile->owner, input($data), $profile->fresh()->version);

    expect(fn () => $update(['city_id' => $foreignCity]))->toThrow(ValidationException::class)
        ->and(fn () => $update(['service_ids' => [$foreignService]]))->toThrow(ValidationException::class)
        ->and(fn () => DB::table('profile_services')->insert(['profile_id' => $profile->id, 'service_id' => $foreignService, 'country_id' => $this->country->id]))
        ->toThrow(QueryException::class);
});

it('stores rates as minor units in the country currency', function () {
    $profile = listing($this->country);

    app(UpdateProfile::class)($profile, $profile->owner, input(['rates' => [['label' => 'One hour', 'amount' => '150.50']]]), 1);

    $rate = $profile->rates()->sole();
    expect($rate->amount_minor)->toBe(15050)->and($rate->currency_code)->toBe('XTS')->and($rate->formatted())->toBe('XTS 150.50');
});

it('converts amounts exactly, by currency', function (string $text, string $currency, ?int $minor) {
    expect(Money::toMinor($text, $currency))->toBe($minor);
})->with([
    ['19.99', 'USD', 1999], ['5', 'USD', 500], ['5.5', 'USD', 550], ['1.005', 'USD', null], ['-1', 'USD', null],
    ['0', 'USD', null], ['1,000', 'USD', null], ['2500', 'UGX', 2500], ['2500.5', 'UGX', null],
]);

it('encrypts contacts at rest', function () {
    $profile = listing($this->country);

    app(UpdateProfile::class)($profile, $profile->owner, input(['contacts' => ['phone' => ['value' => '+000 555 0100', 'is_public' => true]]]), 1);

    expect(DB::table('profile_contact_preferences')->value('value'))->not->toContain('555');
});

it('keeps another account out of the editor', function () {
    $profile = listing($this->country);

    Livewire::actingAs(User::factory()->create())->test(ListingEditor::class, ['profile' => $profile])->assertStatus(404);
});
