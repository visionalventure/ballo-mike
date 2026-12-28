<?php

namespace App\Providers;

use App\Domain\Agencies\Models\Agency;
use App\Domain\Agencies\Policies\AgencyPolicy;
use App\Domain\Content\Models\SitePage;
use App\Domain\Identity\Listeners\RecordAuthenticationEvents;
use App\Domain\Media\Scanning\ClamAvScanner;
use App\Domain\Media\Scanning\Scanner;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\Policies\ProfilePolicy;
use App\Domain\Search\IndexObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app->bind(Scanner::class, ClamAvScanner::class);
        Gate::policy(Profile::class, ProfilePolicy::class);
        Gate::policy(Agency::class, AgencyPolicy::class);
        Vite::useCspNonce();
        IndexObserver::register();
        RateLimiter::for('contact', fn (Request $request) => [
            Limit::perMinute(5)->by('contact-min:'.$request->ip()),
            Limit::perDay(60)->by('contact-day:'.$request->ip()),
        ]);
        RateLimiter::for('suggestions', fn (Request $request) => Limit::perMinute(60)->by('suggest:'.$request->ip()));
        RateLimiter::for('reports', fn (Request $request) => [
            Limit::perHour(5)->by('report-hour:'.$request->ip()),
            Limit::perDay(10)->by('report-day:'.$request->ip()),
        ]);
        RateLimiter::for('photos', fn (Request $request) => Limit::perHour(30)->by('photos:'.$request->user()?->getAuthIdentifier()));
        RateLimiter::for('invitations', fn (Request $request) => Limit::perHour(20)->by('invite:'.$request->user()?->getAuthIdentifier()));
        View::composer('components.layout', fn ($view) => $view->with('footerPages', SitePage::where('published', true)->orderBy('title')->get(['slug', 'title'])));
        Model::shouldBeStrict(! $this->app->isProduction());
        Event::subscribe(RecordAuthenticationEvents::class);
    }
}
