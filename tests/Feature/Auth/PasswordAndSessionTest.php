<?php

use App\Domain\Identity\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

beforeEach(fn () => Notification::fake());

function sessionRow(User $user, string $id): void
{
    DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
}

it('does not reveal whether an address has an account', function (string $email) {
    User::factory()->create(['email' => 'sam@example.com']);

    $this->post('/forgot-password', ['email' => $email])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'If an account exists for that address, a reset link is on its way.');
})->with(['sam@example.com', 'nobody@example.com']);

it('resets the password once and signs out every device', function () {
    $user = User::factory()->create();
    sessionRow($user, 'old-device');
    $this->post('/forgot-password', ['email' => $user->email]);
    Notification::assertSentTo($user, ResetPassword::class);
    $token = Password::broker()->createToken($user);
    $data = ['token' => $token, 'email' => $user->email, 'password' => 'a-brand-new-passphrase', 'password_confirmation' => 'a-brand-new-passphrase'];

    $this->post('/reset-password', $data)->assertSessionHasNoErrors();
    expect(Hash::check('a-brand-new-passphrase', $user->fresh()->password))->toBeTrue()
        ->and(DB::table('sessions')->count())->toBe(0);

    $this->post('/reset-password', $data)->assertSessionHasErrors('email');
});

it('requires the current password to change it', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put('/user/password', [
        'current_password' => 'wrong', 'password' => 'a-brand-new-passphrase', 'password_confirmation' => 'a-brand-new-passphrase',
    ])->assertSessionHasErrorsIn('updatePassword', 'current_password');

    expect(Hash::check('correct-horse-battery', $user->fresh()->password))->toBeTrue();
});

it('revokes only your own other sessions, after password confirmation', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    sessionRow($user, 'mine');
    sessionRow($other, 'theirs');
    $this->actingAs($user);

    $this->delete('/account/sessions/'.hash('sha256', 'mine'))->assertRedirect('/user/confirm-password');

    $this->withSession(['auth.password_confirmed_at' => time()]);
    $this->delete('/account/sessions/'.hash('sha256', 'theirs'))->assertNotFound();
    $this->delete('/account/sessions/'.hash('sha256', 'mine'))->assertRedirect();

    expect(DB::table('sessions')->pluck('id')->all())->toBe(['theirs']);
});

it('never prints raw session ids', function () {
    $user = User::factory()->create();
    sessionRow($user, 'raw-session-credential');

    $this->actingAs($user)->get('/account/security')->assertOk()->assertDontSee('raw-session-credential');
});
