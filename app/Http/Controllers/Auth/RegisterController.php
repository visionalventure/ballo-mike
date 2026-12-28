<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Content\Models\SitePage;
use App\Domain\Identity\Actions\RegisterUser;
use App\Domain\Locations\Models\Country;
use App\Http\Requests\RegisterRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class RegisterController
{
    public function create(): View
    {
        return view('auth.register', [
            'countries' => Country::query()->available()->orderBy('name')->get(),
            'documents' => SitePage::whereIn('slug', ['terms', 'privacy'])->where('published', true)->get()]);
    }

    public function store(RegisterRequest $request, RegisterUser $register): RedirectResponse
    {
        $register(
            $request->string('name')->toString(),
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            $request->string('country_id')->toString(),
            $request->string('whatsapp_number')->toString(),
        );

        return redirect()->route('login')->with('status', 'Check your email to finish setting up your account, then sign in.');
    }
}
