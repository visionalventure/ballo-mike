<?php

namespace App\Domain\Identity\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConfirmNewEmail extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $url) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Confirm your new email address')
            ->line('Sign in and follow this link within an hour to use this address for your account.')
            ->action('Confirm this address', $this->url)
            ->line('If you did not ask for this, ignore it.');
    }
}
