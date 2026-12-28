<?php

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Notifications\AccountAlreadyExists;
use App\Domain\Locations\Models\Country;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\ProfileStatus;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    Notification::fake();
    $this->country = openCountry();
    $this->country->update(['dial_code' => '1']);
});

function signup(array $overrides = []): array
{
    return array_merge([
        'country_id' => Country::value('id'), 'whatsapp_number' => '+1 555 010 0123',
        'name' => 'Sam Example', 'email' => 'sam@example.com', 'adult' => '1', 'password' => 'eight-ch',
    ], $overrides);
}

function profileSignup(array $overrides = []): array
{
    $country = Country::sole();

    return signup(array_merge([
        'display_name' => 'Alex Example', 'gender_option_id' => $country->genders()->where('slug', 'female')->value('id'),
        'dob_day' => '2', 'dob_month' => '3', 'dob_year' => (string) (now()->year - 30), 'city_id' => $country->cities()->sole()->id,
        'dial_code' => '1', 'whatsapp_number' => '0555 010 0123', 'calls' => '1',
    ], $overrides));
}

it('creates a browsing account and signs it in', function () {
    $this->post('/register/browse', signup(['email' => 'SAM@Example.com']))->assertRedirect('/account');

    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->email)->toBe('sam@example.com')
        ->and($user->password)->toStartWith('$argon2id$')
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->country_id)->toBe($this->country->id)
        ->and($user->whatsapp_number)->toBe('+15550100123')
        ->and(DB::table('users')->value('whatsapp_number'))->not->toContain('555')
        ->and($user->isApproved())->toBeFalse()
        ->and($user->getRoleNames()->all())->toBe(['registered_user'])
        ->and(Profile::count())->toBe(0);
    Notification::assertSentTo($user, VerifyEmail::class);
});

it('keeps a quick set-up as a private draft and moves on to the identity check', function () {
    $this->post('/register/profile', profileSignup())->assertSessionHasNoErrors()->assertRedirect('/account/verification');

    $user = User::sole();
    $profile = Profile::sole();
    expect($user->age())->toBe(30)
        ->and(DB::table('users')->value('date_of_birth'))->not->toContain((string) (now()->year - 30))
        ->and($profile->status)->toBe(ProfileStatus::Draft)
        ->and($profile->gender()->value('slug'))->toBe('female')
        ->and($profile->contacts()->pluck('method')->all())->toBe(['phone', 'whatsapp'])
        ->and($profile->contacts()->first()->value)->toBe('+15550100123');
    $this->get('/account/verification')->assertOk();
    $this->get("/listings/{$profile->slug}")->assertNotFound();
});

it('stores description, services and rates from a full set-up', function () {
    $service = $this->country->categories()->sole()->services()->sole()->id;

    $this->post('/register/profile', profileSignup([
        'description' => 'Fictional.', 'service_ids' => [$service], 'rates' => [['label' => 'One hour', 'amount' => '100']],
    ]))->assertSessionHasNoErrors();

    $profile = Profile::sole();
    expect($profile->description)->toBe('Fictional.')->and($profile->services()->count())->toBe(1)->and($profile->rates()->count())->toBe(1);
});

it('leaves nothing behind when part of a profile is refused', function () {
    $this->post('/register/profile', profileSignup(['rates' => [['label' => 'One hour', 'amount' => 'lots']]]))->assertSessionHasErrors();

    expect(User::count())->toBe(0)->and(Profile::count())->toBe(0);
});

it('refuses a profile that breaks the rules', function (Closure $change, string $field) {
    $this->post('/register/profile', profileSignup($change()))->assertSessionHasErrors($field);
    expect(User::count())->toBe(0);
})->with([
    'under 18' => [fn () => ['dob_year' => (string) (now()->year - 17)], 'date_of_birth'],
    'impossible date' => [fn () => ['dob_day' => '31', 'dob_month' => '2'], 'date_of_birth'],
    'option switched off' => [fn () => ['gender_option_id' => Country::sole()->genders()->where('slug', 'gay')->value('id')], 'gender_option_id'],
    'no city' => [fn () => ['city_id' => ''], 'city_id'],
]);

it('starts a new country with the sensitive options off', function () {
    expect($this->country->genders()->where('enabled', true)->pluck('name')->all())->toBe(['Female', 'Male', 'Couple']);
});

it('takes no sign-ups while no country is open', function () {
    $this->country->rule->update(['enabled' => false]);

    $this->post('/register/browse', signup())->assertSessionHasErrors('country_id');
    $this->get('/register/browse')->assertSee('not open in any country');
});

it('shows every sign-up page', function () {
    foreach (['/register', '/register/profile', '/register/profile?setup=full', '/register/agency', '/register/browse'] as $url) {
        $this->get($url)->assertOk();
    }
});

it('does not sign anyone in to an address that is already taken', function () {
    $existing = User::factory()->create(['email' => 'sam@example.com']);

    $this->post('/register/browse', signup())->assertRedirect('/login')->assertSessionHasNoErrors();

    $this->assertGuest();
    expect(User::count())->toBe(1);
    Notification::assertSentTo($existing, AccountAlreadyExists::class);
});

it('rejects invalid registrations', function (array $overrides, string $field) {
    $this->post('/register/browse', signup($overrides))->assertSessionHasErrors($field);
    expect(User::count())->toBe(0);
})->with([
    'no age declaration' => [['adult' => null], 'adult'],
    'short password' => [['password' => 'seven-c'], 'password'],
    'bad email' => [['email' => 'nope'], 'email'],
    'no country' => [['country_id' => ''], 'country_id'],
    'number without country code' => [['whatsapp_number' => '0550100123'], 'whatsapp_number'],
]);

it('keeps unverified users out until they follow the signed link', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get('/account')->assertRedirect('/email/verify');

    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
    $this->actingAs($user)->get($url.'tampered')->assertForbidden();
    $this->actingAs($user)->get($url)->assertRedirect();

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});
