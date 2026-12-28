<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Content\Models\SitePage;
use App\Domain\Identity\AccountType;
use App\Domain\Identity\Actions\RegisterUser;
use App\Domain\Locations\Models\Country;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Services\Models\Service;
use App\Http\Requests\RegisterRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RegisterController
{
    public function choose(): View
    {
        // Only real, public listings. Nothing is shown when there are none.
        return view('auth.choose', [
            'recent' => Profile::query()->visibleToPublic()->with(['cities', 'country', 'photos'])->latest('published_at')->first(),
        ]);
    }

    public function create(Request $request, string $type): View
    {
        $type = AccountType::from($type);
        $full = $type === AccountType::Profile && $request->query('setup') === 'full';
        $countries = Country::query()->available()->with(['rule',
            'regions' => fn ($q) => $q->orderBy('name'),
            'cities' => fn ($q) => $q->orderBy('name'),
            'genders' => fn ($q) => $q->where('enabled', true),
        ])->orderBy('name')->get();

        return view('auth.register', [
            'type' => $type,
            'full' => $full,
            'countries' => $countries,
            'documents' => SitePage::whereIn('slug', ['terms', 'privacy'])->where('published', true)->get(),
            'services' => $full ? Service::where('enabled', true)->whereIn('country_id', $countries->pluck('id'))
                ->whereHas('category', fn ($q) => $q->where('enabled', true))->orderBy('name')->get() : collect(),
        ]);
    }

    public function store(RegisterRequest $request, RegisterUser $register, string $type): RedirectResponse
    {
        $user = $register($request->type(), $request->validated());

        if (! $user) {
            return redirect()->route('login')->with('status', 'Check your email to finish setting up your account, then sign in.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return $request->type() === AccountType::Browse
            ? redirect()->route('account')
            : redirect()->route('account.verification')->with('status', 'Account created. Next, the identity check.');
    }
}
