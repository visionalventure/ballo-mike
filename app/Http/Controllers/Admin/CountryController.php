<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Compliance\Actions\UpdateJurisdictionRule;
use App\Domain\Locations\Models\Country;
use App\Http\Requests\StoreCountryRequest;
use App\Http\Requests\UpdateJurisdictionRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class CountryController
{
    public function index(): View
    {
        return view('admin.countries.index', ['countries' => Country::with('rule')->withCount('categories')->orderBy('name')->get()]);
    }

    public function store(StoreCountryRequest $request, RecordAudit $audit): RedirectResponse
    {
        $country = DB::transaction(function () use ($request, $audit) {
            $country = Country::create($request->validated());
            $country->rule()->create();
            $audit('country.created', $country, ['iso_code' => $country->iso_code]);

            return $country;
        });

        return redirect()->route('admin.countries.show', $country)->with('status', 'Country added. It is disabled.');
    }

    public function show(Country $country): View
    {
        return view('admin.countries.show', [
            'country' => $country->load(['rule', 'categories' => fn ($query) => $query->orderBy('name'), 'categories.services' => fn ($query) => $query->orderBy('name')]),
        ]);
    }

    public function update(UpdateJurisdictionRequest $request, Country $country, UpdateJurisdictionRule $update): RedirectResponse
    {
        $update($country, $request->validated());

        return back()->with('status', 'Jurisdiction rules saved.');
    }
}
