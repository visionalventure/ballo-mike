<?php

namespace App\Domain\Safety\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Carries no detail: email is not the place for it. */
class UrgentReport extends Notification implements ShouldQueue
{
    use Queueable;

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Urgent report waiting')
            ->line('A serious report has been made and needs a person to look at it now.')
            ->action('Open reports', route('admin.reports.index'));
    }
}
