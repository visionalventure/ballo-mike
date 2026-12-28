<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Locations\Actions\AddPlaces;
use App\Domain\Locations\Models\Country;
use App\Domain\Locations\Models\County;
use App\Domain\Locations\Models\Region;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlaceController
{
    public function index(Country $country): View
    {
        return view('admin.countries.places', [
            'country' => $country,
            'regions' => $country->regions()->with(['cities' => fn ($q) => $q->orderBy('name'), 'counties' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
        ]);
    }

    public function storeRegion(Request $request, Country $country, RecordAudit $audit): RedirectResponse
    {
        $request->merge(['slug' => Str::slug($request->string('name')->toString())]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', Rule::unique('regions', 'slug')->where('country_id', $country->id)],
        ]);
        $audit('region.created', $country->regions()->create($data));

        return back()->with('status', 'Region added.');
    }

    public function storeCounty(Request $request, Country $country, Region $region, RecordAudit $audit): RedirectResponse
    {
        $data = $request->validate(['county' => ['required', 'string', 'max:100', Rule::unique('counties', 'name')->where('region_id', $region->id)]]);
        $audit('county.created', County::create(['name' => $data['county'], 'region_id' => $region->id, 'country_id' => $country->id]));

        return back()->with('status', 'County added.');
    }

    public function storeCities(Request $request, Country $country, Region $region, AddPlaces $places): RedirectResponse
    {
        $data = $request->validate(['cities' => ['required', 'string', 'max:5000'], 'county_id' => ['nullable', 'uuid']]);
        $countyId = $data['county_id'] ?? null;

        if ($countyId && ! $region->counties()->whereKey($countyId)->exists()) {
            throw ValidationException::withMessages(['county_id' => 'That county is not in this region.']);
        }

        $added = $places->cities($region, $countyId, $data['cities']);

        return back()->with('status', $added === 1 ? '1 city added.' : "{$added} cities added.");
    }
}
