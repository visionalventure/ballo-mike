<?php

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Notifications\NewSignIn;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;

beforeEach(fn () => Notification::fake());

it('signs in, rotates the session, audits and notifies', function () {
    $user = User::factory()->create();
    $this->get('/login')->assertOk();
    $before = session()->getId();

    $this->post('/login', ['email' => strtoupper($user->email), 'password' => 'correct-horse-battery'])->assertRedirect('/account');

    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($before)
        ->and(AuditLog::where('action', 'auth.login')->where('actor_id', $user->id)->exists())->toBeTrue();
    Notification::assertSentTo($user, NewSignIn::class);
});

it('gives the same error for a wrong password, an unknown address and a suspended account', function (string $case) {
    $user = $case === 'suspended' ? User::factory()->suspended()->create() : User::factory()->create();

    $this->post('/login', [
        'email' => $case === 'unknown' ? 'nobody@example.com' : $user->email,
        'password' => $case === 'wrong' ? 'not-the-password' : 'correct-horse-battery',
    ])->assertSessionHasErrors(['email' => trans('auth.failed')]);

    $this->assertGuest();
    expect(AuditLog::where('action', 'auth.failed')->count())->toBe(1);
})->with(['wrong', 'unknown', 'suspended']);

it('ends the session of a user suspended while signed in', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/account')->assertOk();

    $user->forceFill(['suspended_at' => now()])->save();

    $this->get('/account')->assertRedirect('/login');
    $this->assertGuest();
});

it('throttles repeated failures', function () {
    $user = User::factory()->create();
    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse-battery'])->assertTooManyRequests();
    $this->assertGuest();
});

it('requires the second factor before signing in', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse-battery'])->assertRedirect('/two-factor-challenge');
    $this->assertGuest();

    $this->post('/two-factor-challenge', ['code' => '000000x']);
    $this->assertGuest();

    $this->post('/two-factor-challenge', ['code' => (new Google2FA)->getCurrentOtp('JBSWY3DPEHPK3PXP')])->assertRedirect('/account');
    $this->assertAuthenticatedAs($user);
});

it('accepts a recovery code once', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse-battery']);
    $this->post('/two-factor-challenge', ['recovery_code' => 'recovery-code-one']);

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->recoveryCodes())->not->toContain('recovery-code-one');
});

it('lets a user enable two-factor only after confirming their password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/user/two-factor-authentication')->assertRedirect('/user/confirm-password');
    expect($user->fresh()->two_factor_secret)->toBeNull();

    $this->withSession(['auth.password_confirmed_at' => time()])->post('/user/two-factor-authentication');
    $user->refresh();
    $code = (new Google2FA)->getCurrentOtp(decrypt($user->two_factor_secret));
    $this->withSession(['auth.password_confirmed_at' => time()])->post('/user/confirmed-two-factor-authentication', ['code' => $code]);

    expect($user->fresh()->hasEnabledTwoFactorAuthentication())->toBeTrue()
        ->and(AuditLog::where('action', 'auth.two_factor_enabled')->exists())->toBeTrue();
    $this->get('/account/security')->assertOk();
});
