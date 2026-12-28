<?php

namespace App\Domain\Agencies\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AgencyInvite extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $agencyName, public string $kind) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $ask = $this->kind === 'manager'
            ? 'has invited you to help manage the agency.'
            : 'has asked you to show one of your own listings as part of the agency. Accepting is your choice, and you can leave at any time.';

        return (new MailMessage)
            ->subject('An agency invitation')
            ->line("The agency \"{$this->agencyName}\" {$ask}")
            ->action('Review the invitation', route('account.agency'))
            ->line('Sign in with this email address. If you were not expecting this, ignore it.');
    }
}
