<?php

namespace App\Domain\Identity\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewSignIn extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $ipAddress, public string $at) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New sign-in to your account')
            ->line("Your account was signed in to on {$this->at} (UTC) from IP address {$this->ipAddress}.")
            ->line('If this was not you, reset your password now.')
            ->action('Reset your password', route('password.request'));
    }
}
