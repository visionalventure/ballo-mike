<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Locations\Models\Country;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Tiers\Actions\AssignTier;
use App\Domain\Tiers\Models\ListingTier;
use App\Domain\Tiers\Models\TierAssignment;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TierController
{
    public function index(): View
    {
        return view('admin.tiers.index', ['countries' => Country::orderBy('name')->get()]);
    }

    public function show(Country $country): View
    {
        return view('admin.tiers.show', [
            'country' => $country,
            'tiers' => ListingTier::where('country_id', $country->id)->orderByDesc('rank')->orderBy('name')->get(),
            'assignments' => TierAssignment::with(['tier', 'profile'])->where('country_id', $country->id)
                ->whereNull('cancelled_at')->where('ends_at', '>', now())->orderBy('ends_at')->paginate(50),
        ]);
    }

    public function store(Request $request, Country $country, RecordAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:30', Rule::unique('listing_tiers', 'name')->where('country_id', $country->id)],
            'rank' => ['required', 'integer', 'between:1,100'],
            'max_active' => ['nullable', 'integer', 'between:1,1000'],
        ]);
        $audit('tier.created', ListingTier::create($data + ['country_id' => $country->id]), ['name' => $data['name']]);

        return back()->with('status', 'Tier added. It is off until you turn it on.');
    }

    public function update(Request $request, Country $country, ListingTier $tier, RecordAudit $audit): RedirectResponse
    {
        abort_unless($tier->country_id === $country->id, 404);
        $data = $request->validate(['enabled' => ['required', 'boolean']]);
        $tier->update(['enabled' => (bool) $data['enabled']]);
        $audit('tier.updated', $tier, ['enabled' => $tier->enabled]);

        return back()->with('status', $tier->enabled ? 'Tier is on.' : 'Tier is off.');
    }

    public function assign(Request $request, Country $country, AssignTier $assign): RedirectResponse
    {
        $data = $request->validate([
            'listing' => ['required', 'string', 'max:500'],
            'tier_id' => ['required', 'uuid'],
            'days' => ['required', 'integer', 'between:1,365'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        $tier = ListingTier::where('country_id', $country->id)->findOrFail($data['tier_id']);
        // Staff paste the page address or just its last part.
        $slug = basename((string) parse_url(trim($data['listing']), PHP_URL_PATH));
        $profile = Profile::query()->where('country_id', $country->id)->where(fn (Builder $q) => $q->where('slug', $slug))->first()
            ?? throw ValidationException::withMessages(['listing' => 'No listing in this country has that address.']);

        $assign($profile, $tier, $request->user(), (int) $data['days'], $data['reason']);

        return back()->with('status', 'Listing featured.');
    }

    public function cancel(Request $request, Country $country, TierAssignment $assignment, RecordAudit $audit): RedirectResponse
    {
        abort_unless($assignment->tier()->where('country_id', $country->id)->exists(), 404);
        $assignment->forceFill(['cancelled_at' => now(), 'cancelled_by' => $request->user()->id])->save();
        $audit('tier.cancelled', $assignment->profile()->withTrashed()->firstOrFail());

        return back()->with('status', 'Placement ended.');
    }
}
