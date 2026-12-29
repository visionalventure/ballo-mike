<?php

use App\Domain\Identity\Permission;
use App\Domain\Search\ListingSearch;
use App\Http\Controllers\Account\AgencyController;
use App\Http\Controllers\Account\ListingController;
use App\Http\Controllers\Account\PhotoController as OwnPhotoController;
use App\Http\Controllers\Account\ProfileSettingsController;
use App\Http\Controllers\Account\SavedController;
use App\Http\Controllers\Account\SearchController;
use App\Http\Controllers\Account\SecurityController;
use App\Http\Controllers\Account\VerificationController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CountryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PhotoController as AdminPhotoController;
use App\Http\Controllers\Admin\PlaceController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\TierController;
use App\Http\Controllers\Admin\VerificationController as IdentityReviewController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\Public\AlertController;
use App\Http\Controllers\Public\DirectoryController;
use App\Http\Controllers\Public\ReportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::controller(DirectoryController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('browse', 'browse')->name('browse');
    Route::get('in/{iso}', 'browse')->where('iso', '[a-z]{2}')->name('browse.country');
    Route::get('in/{iso}/{city}', fn (DirectoryController $c, Request $r, ListingSearch $s, string $iso, string $city) => $c->browse($r, $s, $iso, $city))
        ->where('iso', '[a-z]{2}')->name('browse.city');
    Route::get('search/suggestions', 'suggest')->middleware('throttle:suggestions')->name('search.suggest');
    Route::get('listings/{slug}', 'listing')->name('listing');
    Route::post('listings/{slug}/contact', 'reveal')->middleware('throttle:contact')->name('listing.contact');
    Route::get('agencies/{slug}', 'agency')->name('agency');
    Route::get('pages/{slug}', 'page')->name('page');
    Route::get('sitemap.xml', 'sitemap')->name('sitemap');
    Route::get('robots.txt', 'robots');
});

Route::controller(ReportController::class)->group(function () {
    Route::get('listings/{slug}/report', 'create')->name('listing.report');
    Route::post('listings/{slug}/report', 'store')->middleware('throttle:reports')->name('listing.report.store');
});

Route::middleware('signed')->controller(AlertController::class)->whereUuid('search')->group(function () {
    Route::get('alerts/{search}/stop', 'show')->name('alerts.stop');
    Route::post('alerts/{search}/stop', 'stop');
});

Route::get('photos/{media}/{variant}', PhotoController::class)
    ->whereUuid('media')->whereIn('variant', ['large', 'card', 'thumb'])->name('photo');

Route::view('about', 'public.about')->name('about');
Route::view('safety', 'public.safety')->name('safety');
Route::view('faq', 'public.faq')->name('faq');
Route::view('cookies', 'public.cookies')->name('cookies');

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisterController::class, 'choose'])->name('register');
    Route::get('register/{type}', [RegisterController::class, 'create'])->whereIn('type', ['profile', 'agency', 'browse'])->name('register.form');
    Route::post('register/{type}', [RegisterController::class, 'store'])->whereIn('type', ['profile', 'agency', 'browse'])
        ->middleware('throttle:account-forms')->name('register.store');
});

// Open before the email is confirmed, so that sign-up can carry straight on to it.
Route::middleware('auth')->controller(VerificationController::class)->group(function () {
    Route::get('account/verification', 'show')->name('account.verification');
    Route::post('account/verification', 'store')->middleware('throttle:account-forms')->name('account.verification.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('account', 'account.dashboard')->name('account');
    Route::prefix('account/settings')->controller(ProfileSettingsController::class)->group(function () {
        Route::get('/', 'show')->name('account.settings');
        Route::put('/', 'update')->name('account.settings.update');
        Route::post('email', 'requestEmail')->middleware(['password.confirm', 'throttle:account-forms'])->name('account.email.request');
        Route::get('email/confirm', 'confirmEmail')->middleware('signed')->name('account.email.confirm');
    });

    Route::get('account/security', [SecurityController::class, 'show'])->name('account.security');
    Route::delete('account/sessions/{key}', [SecurityController::class, 'destroySession'])
        ->middleware('password.confirm')->name('account.sessions.destroy');

    Route::prefix('account/searches')->controller(SearchController::class)->group(function () {
        Route::get('/', 'index')->name('account.searches');
        Route::post('/', 'store')->middleware('throttle:account-forms')->name('account.searches.store');
        Route::patch('{search}', 'update')->whereUuid('search')->name('account.searches.update');
        Route::delete('{search}', 'destroy')->whereUuid('search')->name('account.searches.destroy');
    });

    Route::controller(SavedController::class)->group(function () {
        Route::get('account/saved', 'index')->name('account.saved');
        Route::post('account/saved/{slug}', 'store')->name('account.saved.store');
        Route::delete('account/saved/{slug}', 'destroy')->name('account.saved.destroy');
    });

    Route::prefix('account/listings')->name('account.listings.')->controller(ListingController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:account-forms')->name('store');
        Route::get('{profile}/edit', 'edit')->name('edit');
        Route::get('{profile}/preview', 'preview')->name('preview');
        Route::post('{profile}/status', 'transition')->name('status');
        Route::delete('{profile}/agency', 'leaveAgency')->name('leave-agency');
        Route::post('{profile}/online', 'online')->name('online');
    });

    // Scoped: a photo can only be touched through the listing it belongs to.
    Route::prefix('account/listings/{profile}/photos')->name('account.photos.')->scopeBindings()->controller(OwnPhotoController::class)->group(function () {
        Route::post('/', 'store')->middleware('throttle:photos')->name('store');
        Route::post('{media}/allow', 'allow')->name('allow');
        Route::post('{media}/main', 'main')->name('main');
        Route::delete('{media}', 'destroy')->name('destroy');
    });

    Route::prefix('account/agency')->controller(AgencyController::class)->group(function () {
        Route::get('/', 'show')->name('account.agency');
        Route::post('/', 'store')->name('account.agency.store');
        Route::put('{agency}', 'update')->name('account.agency.update');
        Route::post('{agency}/invitations', 'invite')->middleware('throttle:invitations')->name('account.agency.invite');
        Route::post('invitations/{invitation}', 'accept')->name('account.agency.accept');
        Route::delete('{agency}/managers/{member}', 'removeManager')->name('account.agency.remove-manager');
        Route::delete('{agency}/listings/{profile}', 'release')->name('account.agency.release');
    });
});

Route::middleware(['auth', 'verified', 'staff'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('audit', [DashboardController::class, 'audit'])
        ->middleware('permission:'.Permission::ViewAudit->value)->name('audit');

    Route::middleware('permission:'.Permission::ModerateListings->value)->controller(ReviewController::class)->group(function () {
        Route::get('reviews', 'index')->name('reviews.index');
        Route::get('reviews/{profile}', 'show')->name('reviews.show');
        Route::post('reviews/{profile}', 'decide')->name('reviews.decide');
        Route::post('agencies/{agency}/decision', 'decideAgency')->name('agencies.decide');
    });

    Route::middleware('permission:'.Permission::ModerateListings->value)->controller(AdminReportController::class)->group(function () {
        Route::get('reports', 'index')->name('reports.index');
        Route::post('reports/{profile}', 'decide')->whereUuid('profile')->name('reports.decide');
    });

    Route::middleware('permission:'.Permission::ModerateListings->value)->controller(AdminPhotoController::class)->group(function () {
        Route::get('photos', 'index')->name('photos.index');
        Route::post('photos/{media}', 'decide')->name('photos.decide');
    });

    Route::middleware('permission:'.Permission::ReviewVerifications->value)->controller(IdentityReviewController::class)->group(function () {
        Route::get('verifications', 'index')->name('verifications.index');
        Route::get('verifications/{verification}', 'show')->name('verifications.show');
        Route::get('verifications/{verification}/documents/{kind}', 'document')->name('verifications.document');
        Route::post('verifications/{verification}', 'decide')->name('verifications.decide');
    });

    Route::middleware('permission:'.Permission::ManagePlaces->value)->scopeBindings()->controller(PlaceController::class)->group(function () {
        Route::get('countries/{country}/places', 'index')->name('places.index');
        Route::post('countries/{country}/regions', 'storeRegion')->name('places.region');
        Route::post('countries/{country}/regions/{region}/counties', 'storeCounty')->name('places.county');
        Route::post('countries/{country}/regions/{region}/cities', 'storeCities')->name('places.cities');
    });

    Route::middleware('permission:'.Permission::ManageTeam->value)->controller(TeamController::class)->group(function () {
        Route::get('team', 'index')->name('team.index');
        Route::get('team/countries/{country}', 'country')->name('team.country');
        Route::put('team/countries/{country}', 'updateCountry')->name('team.country.update');
        Route::put('team/contacts', 'contacts')->middleware('password.confirm')->name('team.contacts');
        Route::post('team/staff', 'grant')->middleware('password.confirm')->name('team.grant');
        Route::delete('team/staff/{user}/{role}', 'revoke')->whereUuid('user')->middleware('password.confirm')->name('team.revoke');
    });

    Route::middleware('permission:'.Permission::ManageTiers->value)->scopeBindings()->controller(TierController::class)->group(function () {
        Route::get('tiers', 'index')->name('tiers.index');
        Route::get('tiers/{country}', 'show')->name('tiers.show');
        Route::post('tiers/{country}', 'store')->name('tiers.store');
        Route::patch('tiers/{country}/levels/{tier}', 'update')->withoutScopedBindings()->name('tiers.update');
        Route::post('tiers/{country}/assignments', 'assign')->name('tiers.assign');
        Route::delete('tiers/{country}/assignments/{assignment}', 'cancel')->withoutScopedBindings()->name('tiers.cancel');
    });

    Route::middleware('permission:'.Permission::ManagePages->value)->controller(PageController::class)->group(function () {
        Route::get('pages', 'index')->name('pages.index');
        Route::get('pages/{slug}', 'edit')->name('pages.edit');
        Route::put('pages/{slug}', 'update')->middleware('password.confirm')->name('pages.update');
    });

    Route::middleware('permission:'.Permission::ManageCountries->value)->group(function () {
        Route::get('countries', [CountryController::class, 'index'])->name('countries.index');
        Route::get('countries/{country}', [CountryController::class, 'show'])->name('countries.show');
        Route::post('countries', [CountryController::class, 'store'])->middleware('password.confirm')->name('countries.store');
        Route::put('countries/{country}', [CountryController::class, 'update'])->middleware('password.confirm')->name('countries.update');
        Route::put('countries/{country}/dial-code', [CountryController::class, 'dialCode'])->name('countries.dial-code');
        Route::post('countries/{country}/genders', [CountryController::class, 'storeGender'])->name('genders.store');
        Route::patch('countries/{country}/genders/{gender}', [CountryController::class, 'toggleGender'])->scopeBindings()->name('genders.toggle');
    });

    Route::middleware('permission:'.Permission::ManageCategories->value)->scopeBindings()->group(function () {
        Route::post('countries/{country}/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::patch('countries/{country}/categories/{category}', [CategoryController::class, 'toggle'])->name('categories.toggle');
        Route::post('countries/{country}/categories/{category}/services', [ServiceController::class, 'store'])->name('services.store');
        Route::patch('countries/{country}/categories/{category}/services/{service}', [ServiceController::class, 'toggle'])->name('services.toggle');
    });
});
