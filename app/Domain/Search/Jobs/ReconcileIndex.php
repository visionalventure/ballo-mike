<?php

namespace App\Domain\Search\Jobs;

use App\Domain\Profiles\Models\Profile;
use App\Domain\Search\SearchIndex;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Rebuilds the whole index from the database. Used when something affects many listings at once
 * (a country closes, a service is renamed, an account is suspended) and on a timer.
 */
class ReconcileIndex implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 600;

    public function __construct()
    {
        $this->afterCommit();
    }

    public function handle(SearchIndex $index): void
    {
        $index->configure();
        $visible = [];

        Profile::query()->visibleToPublic()->with(SearchIndex::RELATIONS)->chunkById(500, function ($profiles) use ($index, &$visible) {
            $index->put($profiles);
            $visible = [...$visible, ...$profiles->modelKeys()];
        });

        $index->remove(array_values(array_diff($index->ids(), $visible)));
    }
}
