<?php

namespace App\Domain\Search\Actions;

use App\Domain\Search\Criteria;
use App\Domain\Search\ListingSearch;
use App\Domain\Search\Models\SavedSearch;
use App\Domain\Search\Notifications\NewMatches;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class SendSearchAlerts
{
    public function __construct(private ListingSearch $search) {}

    public function __invoke(): void
    {
        SavedSearch::query()->where('alerts', true)->with('user')->chunkById(200, function ($saved) {
            foreach ($saved as $one) {
                $this->send($one);
            }
        });
    }

    private function send(SavedSearch $saved): void
    {
        if ($saved->user->isSuspended() || ! $saved->user->hasVerifiedEmail()) {
            return;
        }

        try {
            $criteria = Criteria::from($saved->filters);
        } catch (ModelNotFoundException) {
            return; // the country or city is no longer open
        }

        $now = now();
        $count = $this->search->query($criteria)->where('profiles.published_at', '>', $saved->alerted_until)->count();

        // With the search service down, word matches would be incomplete: try again next time.
        if ($this->search->degraded) {
            return;
        }

        $saved->update(['alerted_until' => $now]);

        if ($count > 0) {
            $saved->user->notify(new NewMatches($saved, $count));
        }
    }
}
