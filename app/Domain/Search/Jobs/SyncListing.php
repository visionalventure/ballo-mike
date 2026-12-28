<?php

namespace App\Domain\Search\Jobs;

use App\Domain\Profiles\Models\Profile;
use App\Domain\Search\SearchIndex;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Makes the index agree with the database for one listing. Safe to run any number of times. */
class SyncListing implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 60, 300];

    public function __construct(public string $profileId)
    {
        $this->afterCommit();
    }

    public function handle(SearchIndex $index): void
    {
        $visible = Profile::query()->visibleToPublic()->with(SearchIndex::RELATIONS)->whereKey($this->profileId)->get();

        $visible->isEmpty() ? $index->remove([$this->profileId]) : $index->put($visible);
    }
}
