<?php

namespace App\Http\Controllers\Account;

use App\Domain\Agencies\Actions\ManageAgency;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Locations\Models\Country;
use App\Domain\Media\Models\Media;
use App\Domain\Profiles\Actions\CreateProfile;
use App\Domain\Profiles\Actions\TransitionProfile;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\Presence;
use App\Domain\Profiles\ProfileStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ListingController
{
    public function index(Request $request): View
    {
        return view('account.listings.index', [
            'listings' => Profile::with('country')->where('owner_id', $request->user()->id)->latest()->get(),
            'countries' => Country::query()->available()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, CreateProfile $create): RedirectResponse
    {
        $data = $request->validate([
            'country_id' => ['required', 'uuid', 'exists:countries,id'],
            'display_name' => ['required', 'string', 'max:60'],
        ]);

        $profile = $create($request->user(), Country::findOrFail($data['country_id']), $data['display_name']);

        return redirect()->route('account.listings.edit', $profile);
    }

    public function edit(Profile $profile): View
    {
        Gate::authorize('update', $profile);

        return view('account.listings.edit', [
            'profile' => $profile->load(['country', 'agency', 'history', 'currentTier.tier']),
            'missing' => $profile->missingVerifications(),
            'photos' => Media::where('profile_id', $profile->id)->whereNotIn('status', ['removed', 'held'])->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function preview(Profile $profile): View
    {
        Gate::authorize('view', $profile);

        return view('public.listing', [
            'profile' => $profile->load(['country.rule', 'cities', 'services', 'rates', 'contacts', 'agency', 'gender', 'owner', 'photos']),
            'preview' => true,
            'revealed' => null,
        ]);
    }

    public function transition(Request $request, Profile $profile, TransitionProfile $transition): RedirectResponse
    {
        Gate::authorize('update', $profile);
        $data = $request->validate([
            'to' => ['required', Rule::enum(ProfileStatus::class)],
            'version' => ['required', 'integer'],
        ]);
        $to = ProfileStatus::from($data['to']);

        // Moderator-only moves are not reachable from the account area.
        abort_if(in_array($to, [ProfileStatus::Rejected, ProfileStatus::Suspended, ProfileStatus::Expired], true), 403);
        abort_if($to === ProfileStatus::Approved && $profile->status !== ProfileStatus::Published, 403);

        $transition($profile, $to, $request->user(), expectedVersion: (int) $data['version']);

        return redirect()->route('account.listings.edit', $profile)->with('status', 'Listing is now: '.$to->label().'.');
    }

    /** Only the listed person decides whether visitors see that they are online. */
    public function online(Request $request, Profile $profile, Presence $presence, RecordAudit $audit): RedirectResponse
    {
        Gate::authorize('own', $profile);
        $show = $request->validate(['show' => ['required', 'boolean']])['show'];
        $profile->forceFill(['show_online' => (bool) $show])->save();
        $audit('listing.online_status', $profile, ['shown' => (bool) $show]);

        if ($show) {
            $presence->seen($request->user());
        } elseif (! Profile::where('owner_id', $request->user()->id)->where('show_online', true)->exists()) {
            $presence->forget($request->user());
        }

        return back()->with('status', $show ? 'Visitors can now see when you are online.' : 'Your online status is hidden.');
    }

    public function leaveAgency(Request $request, Profile $profile, ManageAgency $agencies): RedirectResponse
    {
        Gate::authorize('own', $profile);
        $agencies->detach($profile, $request->user());

        return back()->with('status', 'This listing is no longer part of an agency.');
    }
}
