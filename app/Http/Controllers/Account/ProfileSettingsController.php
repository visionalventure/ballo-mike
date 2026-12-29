<?php

namespace App\Http\Controllers\Account;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Actions\ChangeEmail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProfileSettingsController
{
    public function show(Request $request): View
    {
        return view('account.settings', ['user' => $request->user()]);
    }

    public function update(Request $request, RecordAudit $audit): RedirectResponse
    {
        $number = preg_replace('/[\s().-]+/', '', (string) $request->input('whatsapp_number'));
        $data = $request->merge(['whatsapp_number' => $number === '' ? null : $number])->validate([
            'name' => ['required', 'string', 'max:100'],
            'whatsapp_number' => ['nullable', 'regex:/^\+[1-9]\d{6,14}$/'],
        ], ['whatsapp_number.regex' => 'Start the number with + and the country code.']);

        $user = $request->user();
        $user->forceFill($data)->save();
        $audit('account.updated', $user); // values stay out of the log

        return back()->with('status', 'Saved.');
    }

    public function requestEmail(Request $request, ChangeEmail $change): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        $change->request($request->user(), $data['email']);

        return back()->with('status', 'Check the new address for a link. Nothing changes until you follow it.');
    }

    public function confirmEmail(Request $request, ChangeEmail $change): RedirectResponse
    {
        $done = $change->confirm($request->user(), (string) $request->query('token'));

        return redirect()->route('account.settings')->with('status', $done
            ? 'Your email address has been changed.'
            : 'That link can no longer be used. Ask for a new one.');
    }
}
