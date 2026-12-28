<?php

namespace App\Http\Controllers\Account;

use App\Domain\Agencies\Actions\ManageAgency;
use App\Domain\Agencies\Models\Agency;
use App\Domain\Agencies\Models\AgencyInvitation;
use App\Domain\Identity\Models\User;
use App\Domain\Locations\Models\Country;
use App\Domain\Profiles\Models\Profile;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AgencyController
{
    public function __construct(private ManageAgency $agencies) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $roles = DB::table('agency_members')->where('user_id', $user->id)->pluck('role', 'agency_id');

        return view('account.agency', [
            'agencies' => Agency::with(['country.cities', 'members', 'profiles', 'invitations'])->whereIn('id', $roles->keys())->orderBy('name')->get(),
            'roles' => $roles,
            'invitations' => AgencyInvitation::with('agency')->where('email', mb_strtolower($user->email))->where('expires_at', '>', now())->get(),
            'myListings' => Profile::where('owner_id', $user->id)->whereNull('agency_id')->get(),
            'countries' => Country::query()->available()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'country_id' => ['required', 'uuid', 'exists:countries,id'],
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->agencies->create($request->user(), Country::findOrFail($data['country_id']), $data['name'], $data['description'] ?? null);

        return redirect()->route('account.agency')->with('status', 'Agency created. It becomes public once a moderator approves it.');
    }

    public function update(Request $request, Agency $agency): RedirectResponse
    {
        Gate::authorize('manage', $agency);
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'description' => ['nullable', 'string', 'max:2000']]);
        $this->agencies->update($agency, $data['name'], $data['description'] ?? null);

        return back()->with('status', 'Agency saved.');
    }

    public function invite(Request $request, Agency $agency): RedirectResponse
    {
        Gate::authorize('manage', $agency);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'], 'kind' => ['required', Rule::in(['manager', 'listing'])],
            'display_name' => ['nullable', 'string', 'max:60'], 'city_id' => ['nullable', 'uuid'], 'description' => ['nullable', 'string', 'max:4000'],
        ]);
        $this->agencies->invite($agency, $data['email'], $data['kind'], $data);

        return back()->with('status', 'Invitation sent.');
    }

    public function accept(Request $request, AgencyInvitation $invitation): RedirectResponse
    {
        $data = $request->validate(['profile_id' => ['nullable', 'uuid']]);
        $profile = isset($data['profile_id']) ? Profile::find($data['profile_id']) : null;
        $this->agencies->accept($invitation, $request->user(), $profile);

        return redirect()->route('account.agency')->with('status', 'Invitation accepted.');
    }

    public function removeManager(Agency $agency, User $member): RedirectResponse
    {
        Gate::authorize('manage', $agency);
        $this->agencies->removeManager($agency, $member);

        return back()->with('status', 'Manager removed.');
    }

    public function release(Request $request, Agency $agency, Profile $profile): RedirectResponse
    {
        Gate::authorize('manage', $agency);
        abort_unless(Profile::query()->whereKey($profile->id)->where(fn (Builder $q) => $q->where('agency_id', $agency->id))->exists(), 404);
        $this->agencies->detach($profile, $request->user());

        return back()->with('status', 'Listing removed from the agency.');
    }
}
