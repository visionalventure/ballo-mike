<?php

namespace App\Domain\Identity\Notifications;

use App\Domain\Identity\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "Something of yours was decided." The reason is only shown after signing in. */
class DecisionNotice extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $subject, public string $url)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Someone whose account has been closed is not told anything: during an investigation a warning
     * could put a person at risk. Read fresh, because closing may follow the decision.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $notifiable instanceof User && User::whereKey($notifiable->id)->whereNull('suspended_at')->exists();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->subject)->line($this->subject.'. Sign in for details.')->action('Sign in', $this->url);
    }
}
