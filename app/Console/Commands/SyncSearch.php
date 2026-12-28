<?php

namespace App\Console\Commands;

use App\Domain\Search\Jobs\ReconcileIndex;
use Illuminate\Console\Command;

class SyncSearch extends Command
{
    protected $signature = 'search:sync';

    protected $description = 'Make the search index match the public listings.';

    public function handle(): int
    {
        if (config('search.enabled')) {
            ReconcileIndex::dispatchSync();
        }

        return self::SUCCESS;
    }
}
