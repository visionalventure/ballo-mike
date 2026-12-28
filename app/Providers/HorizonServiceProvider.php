<?php

namespace App\Providers;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Permission;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    protected function gate(): void
    {
        Gate::define('viewHorizon', fn (?User $user = null): bool => $user !== null
            && ! $user->isSuspended()
            && $user->hasEnabledTwoFactorAuthentication()
            && $user->can(Permission::ViewHorizon->value));
    }

    /** Horizon allows everyone in "local" by default; require the gate in every environment. */
    protected function authorization(): void
    {
        $this->gate();
        Horizon::auth(fn ($request) => Gate::check('viewHorizon', [$request->user()]));
    }
}
