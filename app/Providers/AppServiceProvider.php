<?php

namespace App\Providers;

use App\Domain\Identity\Listeners\RecordAuthenticationEvents;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        Event::subscribe(RecordAuthenticationEvents::class);
    }
}
