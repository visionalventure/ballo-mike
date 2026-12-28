<?php

namespace App\Http\Middleware;

use App\Domain\Identity\Permission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Admin area: staff permission, and two-factor authentication is mandatory. */
class EnsureStaffSecured
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless((bool) $user?->can(Permission::AdminAccess->value), 404);

        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('account.security')
                ->with('status', 'Turn on two-factor authentication to use the admin area.');
        }

        return $next($request);
    }
}
