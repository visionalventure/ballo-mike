<?php

namespace App\Domain\Identity\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WorkWaiting extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param array<string, int> $counts only what this person may act on */
    public function __construct(public array $counts) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject('Waiting for you: '.array_sum($this->counts).' to review');

        foreach ($this->counts as $label => $count) {
            $mail->line("{$label}: {$count}");
        }

        return $mail->action('Open the admin area', route('admin.dashboard'));
    }
}
