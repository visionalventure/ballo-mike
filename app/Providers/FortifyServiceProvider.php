<?php

namespace App\Providers;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Actions\ResetUserPassword;
use App\Domain\Identity\Actions\UpdateUserPassword;
use App\Domain\Identity\Models\User;
use App\Http\Responses\PasswordResetLinkResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Same answer whether or not the address has an account.
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkResponse::class);
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, PasswordResetLinkResponse::class);
    }

    public function boot(): void
    {
        Fortify::ignoreRoutes();
        $this->loadRoutesFrom(base_path('vendor/laravel/fortify/routes/routes.php'));

        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);

        Fortify::loginView(fn () => view('auth.login'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::verifyEmailView(fn () => view('auth.verify-email'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));

        Fortify::authenticateUsing(function (Request $request): ?User {
            $email = Str::lower($request->string('email')->toString());
            $password = $request->string('password')->toString();
            $user = User::where('email', $email)->first();

            // Hash even for unknown accounts so timing does not reveal them.
            $valid = Hash::check($password, $user->password ?? $this->dummyHash());

            if ($user && $valid && ! $user->isSuspended()) {
                return $user;
            }

            app(RecordAudit::class)('auth.failed', $user);

            return null;
        });

        RateLimiter::for('login', function (Request $request) {
            $email = Str::transliterate(Str::lower($request->string('email')->toString()));

            return [
                Limit::perMinute(5)->by('login-min:'.$email.'|'.$request->ip()),
                Limit::perHour(20)->by('login-hour:'.$email.'|'.$request->ip()),
                Limit::perMinute(30)->by('login-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)
            ->by('2fa:'.$request->session()->get('login.id').'|'.$request->ip()));

        RateLimiter::for('account-forms', fn (Request $request) => Limit::perMinute(5)->by('forms:'.$request->ip()));
    }

    private function dummyHash(): string
    {
        return cache()->rememberForever('auth.dummy-hash', fn () => Hash::make(Str::random(40)));
    }
}
