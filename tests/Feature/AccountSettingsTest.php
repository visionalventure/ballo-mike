<?php

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Notifications\AccountAlreadyExists;
use App\Domain\Identity\Notifications\ConfirmNewEmail;
use App\Domain\Identity\Notifications\EmailChanged;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->user = User::factory()->create(['email' => 'old@example.test']);
    $this->actingAs($this->user)->withSession(['auth.password_confirmed_at' => time()]);
});

/** The link sent to the new address. */
function emailLink(): string
{
    $url = '';
    Notification::assertSentOnDemand(ConfirmNewEmail::class, function (ConfirmNewEmail $mail) use (&$url) {
        $url = $mail->url;

        return true;
    });

    return $url;
}

it('saves the name and WhatsApp number', function () {
    $this->put('/account/settings', ['name' => 'New Name', 'whatsapp_number' => '+1 555 010 0123'])->assertSessionHasNoErrors();

    expect($this->user->fresh()->name)->toBe('New Name')
        ->and($this->user->fresh()->whatsapp_number)->toBe('+15550100123');
    $this->put('/account/settings', ['name' => 'New Name', 'whatsapp_number' => '0555'])->assertSessionHasErrors('whatsapp_number');
});

it('asks for the password before changing the email', function () {
    $this->withSession(['auth.password_confirmed_at' => 0])
        ->post('/account/settings/email', ['email' => 'new@example.test'])->assertRedirect('/user/confirm-password');
});

it('changes the email only once the new address follows its link', function () {
    $this->post('/account/settings/email', ['email' => 'New@example.test'])->assertSessionHasNoErrors();
    expect($this->user->fresh()->email)->toBe('old@example.test');

    $link = emailLink();
    $this->get($link)->assertRedirect('/account/settings');
    expect($this->user->fresh()->email)->toBe('new@example.test');
    Notification::assertSentOnDemand(EmailChanged::class, fn ($n, $c, $to) => $to->routes['mail'] === 'old@example.test');

    $this->get($link)->assertSessionHas('status', 'That link can no longer be used. Ask for a new one.');
});

it('does not let another account or an altered link use it', function () {
    $this->post('/account/settings/email', ['email' => 'new@example.test']);
    $link = emailLink();

    $this->get($link.'x')->assertForbidden();
    $this->actingAs($other = User::factory()->create())->get($link);

    expect($other->fresh()->email)->not->toBe('new@example.test')
        ->and($this->user->fresh()->email)->toBe('old@example.test');
});

it('answers the same for a taken address and only tells its owner', function () {
    $taken = User::factory()->create(['email' => 'taken@example.test']);

    $this->post('/account/settings/email', ['email' => 'taken@example.test'])
        ->assertSessionHas('status', 'Check the new address for a link. Nothing changes until you follow it.');

    Notification::assertSentTo($taken, AccountAlreadyExists::class);
    Notification::assertNothingSentTo(Notification::route('mail', 'taken@example.test'));
    Notification::assertSentOnDemandTimes(ConfirmNewEmail::class, 0);
});
