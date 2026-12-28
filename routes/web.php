<?php

use App\Domain\Identity\Permission;
use App\Domain\Locations\Models\Country;
use App\Http\Controllers\Account\SecurityController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CountryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home', ['countries' => Country::query()->available()->orderBy('name')->get()]))->name('home');

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:account-forms')->name('register.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('account', 'account.dashboard')->name('account');
    Route::get('account/security', [SecurityController::class, 'show'])->name('account.security');
    Route::delete('account/sessions/{key}', [SecurityController::class, 'destroySession'])
        ->middleware('password.confirm')->name('account.sessions.destroy');
});

Route::middleware(['auth', 'verified', 'staff'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('audit', [DashboardController::class, 'audit'])
        ->middleware('permission:'.Permission::ViewAudit->value)->name('audit');

    Route::middleware('permission:'.Permission::ManageCountries->value)->group(function () {
        Route::get('countries', [CountryController::class, 'index'])->name('countries.index');
        Route::get('countries/{country}', [CountryController::class, 'show'])->name('countries.show');
        Route::post('countries', [CountryController::class, 'store'])->middleware('password.confirm')->name('countries.store');
        Route::put('countries/{country}', [CountryController::class, 'update'])->middleware('password.confirm')->name('countries.update');
    });

    Route::middleware('permission:'.Permission::ManageCategories->value)->scopeBindings()->group(function () {
        Route::post('countries/{country}/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::patch('countries/{country}/categories/{category}', [CategoryController::class, 'toggle'])->name('categories.toggle');
    });
});
