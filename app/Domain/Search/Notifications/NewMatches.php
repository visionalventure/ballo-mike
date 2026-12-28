<?php

namespace App\Domain\Search\Notifications;

use App\Domain\Search\Models\SavedSearch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/** Deliberately says nothing about who or what matched: an inbox may be seen by others. */
class NewMatches extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private SavedSearch $search, private int $count) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New results for a saved search')
            ->line($this->count === 1 ? 'There is 1 new result for a search you saved.' : "There are {$this->count} new results for a search you saved.")
            ->action('See results', route('browse', $this->search->filters))
            ->line('[Stop these emails]('.URL::signedRoute('alerts.stop', ['search' => $this->search->id]).')');
    }
}
