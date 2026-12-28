<?php

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Notifications\AccountAlreadyExists;
use App\Domain\Locations\Models\Country;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    Notification::fake();
    $this->country = openCountry();
});

function signup(array $overrides = []): array
{
    return array_merge([
        'country_id' => Country::value('id'), 'whatsapp_number' => '+1 555 010 0123',
        'name' => 'Sam Example', 'email' => 'sam@example.com', 'adult' => '1',
        'password' => 'correct-horse-battery', 'password_confirmation' => 'correct-horse-battery',
    ], $overrides);
}

it('creates an unverified registered user with an argon2id hash and no session', function () {
    $this->post('/register', signup(['email' => 'SAM@Example.com']))->assertRedirect('/login');

    $user = User::sole();
    expect($user->email)->toBe('sam@example.com')
        ->and($user->password)->toStartWith('$argon2id$')
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->country_id)->toBe($this->country->id)
        ->and($user->whatsapp_number)->toBe('+15550100123')
        ->and(DB::table('users')->value('whatsapp_number'))->not->toContain('555')
        ->and($user->isApproved())->toBeFalse()
        ->and($user->getRoleNames()->all())->toBe(['registered_user']);
    $this->assertGuest();
    Notification::assertSentTo($user, VerifyEmail::class);
});

it('takes no sign-ups while no country is open', function () {
    $this->country->rule->update(['enabled' => false]);

    $this->post('/register', signup())->assertSessionHasErrors('country_id');
    $this->get('/register')->assertSee('not open in any country');
});

it('answers a taken address exactly like a new one', function () {
    $existing = User::factory()->create(['email' => 'sam@example.com']);

    $this->post('/register', signup())
        ->assertRedirect('/login')
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'Check your email to finish setting up your account, then sign in.');

    expect(User::count())->toBe(1);
    Notification::assertSentTo($existing, AccountAlreadyExists::class);
});

it('rejects invalid registrations', function (array $overrides, string $field) {
    $this->post('/register', signup($overrides))->assertSessionHasErrors($field);
    expect(User::count())->toBe(0);
})->with([
    'no age declaration' => [['adult' => null], 'adult'],
    'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
    'unconfirmed password' => [['password_confirmation' => 'something-else-entirely'], 'password'],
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
