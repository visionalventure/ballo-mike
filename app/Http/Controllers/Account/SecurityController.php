<?php

namespace App\Http\Controllers\Account;

use App\Domain\Audit\Actions\RecordAudit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SecurityController
{
    public function show(Request $request): View
    {
        $sessions = DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn (object $session) => (object) [
                // The raw session id is a credential and never reaches the page.
                'key' => hash('sha256', $session->id),
                'current' => $session->id === $request->session()->getId(),
                'ip' => $session->ip_address,
                'agent' => $session->user_agent,
                'lastSeen' => now()->setTimestamp($session->last_activity)->diffForHumans(),
            ]);

        return view('account.security', ['user' => $request->user(), 'sessions' => $sessions]);
    }

    public function destroySession(Request $request, string $key, RecordAudit $audit): RedirectResponse
    {
        $id = DB::table('sessions')->where('user_id', $request->user()->id)->pluck('id')
            ->first(fn (string $id) => hash_equals(hash('sha256', $id), $key));

        abort_if($id === null || $id === $request->session()->getId(), 404);

        DB::table('sessions')->where('id', $id)->delete();
        // Otherwise a "remember me" cookie on that device would sign it straight back in.
        $request->user()->forceFill(['remember_token' => Str::random(60)])->save();
        $audit('auth.session_revoked', $request->user());

        return back()->with('status', 'Session signed out.');
    }
}
