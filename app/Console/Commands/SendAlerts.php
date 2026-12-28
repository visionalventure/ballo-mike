<?php

namespace App\Console\Commands;

use App\Domain\Search\Actions\SendSearchAlerts;
use Illuminate\Console\Command;

class SendAlerts extends Command
{
    protected $signature = 'search:alerts';

    protected $description = 'Email people about new results for their saved searches.';

    public function handle(SendSearchAlerts $send): int
    {
        $send();

        return self::SUCCESS;
    }
}
