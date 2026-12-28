<?php

namespace App\Http\Middleware;

use App\Domain\Profiles\Presence;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordPresence
{
    public function __construct(private Presence $presence) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($user = $request->user()) {
            $this->presence->seen($user);
        }

        return $next($request);
    }
}
