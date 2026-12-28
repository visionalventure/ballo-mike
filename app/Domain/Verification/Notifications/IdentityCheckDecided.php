<?php

namespace App\Domain\Verification\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class IdentityCheckDecided extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public bool $approved) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Nothing sensitive in the message itself: the reason is shown only after signing in.
        return (new MailMessage)
            ->subject($this->approved ? 'Your account is approved' : 'Your account was not approved')
            ->line($this->approved ? 'Your account has been checked and approved.' : 'Sign in to see why, and what you can do.')
            ->action('Open your account', route('account.verification'));
    }
}
