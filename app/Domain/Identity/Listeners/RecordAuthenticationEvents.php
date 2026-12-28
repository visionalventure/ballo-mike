<?php

namespace App\Domain\Identity\Listeners;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Notifications\NewSignIn;
use App\Domain\Profiles\Presence;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

class RecordAuthenticationEvents
{
    public function __construct(private RecordAudit $audit) {}

    public function login(Login $event): void
    {
        /** @var User $user */
        $user = $event->user;
        ($this->audit)('auth.login', $user, actorId: $user->id);
        $user->notify(new NewSignIn((string) request()->ip(), now()->toDateTimeString()));
    }

    public function logout(Logout $event): void
    {
        if ($event->user instanceof User) {
            app(Presence::class)->forget($event->user); // signing out means offline
            ($this->audit)('auth.logout', $event->user, actorId: $event->user->id);
        }
    }

    public function twoFactorConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        /** @var Authenticatable&Model $user */
        $user = $event->user;
        ($this->audit)('auth.two_factor_enabled', $user);
    }

    public function twoFactorDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        /** @var Authenticatable&Model $user */
        $user = $event->user;
        ($this->audit)('auth.two_factor_disabled', $user);
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(Login::class, [self::class, 'login']);
        $events->listen(Logout::class, [self::class, 'logout']);
        $events->listen(TwoFactorAuthenticationConfirmed::class, [self::class, 'twoFactorConfirmed']);
        $events->listen(TwoFactorAuthenticationDisabled::class, [self::class, 'twoFactorDisabled']);
    }
}
