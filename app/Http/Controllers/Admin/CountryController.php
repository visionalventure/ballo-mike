<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Compliance\Actions\UpdateJurisdictionRule;
use App\Domain\Locations\Models\Country;
use App\Domain\Profiles\Models\GenderOption;
use App\Http\Requests\StoreCountryRequest;
use App\Http\Requests\UpdateJurisdictionRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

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
            'country' => $country->load(['genders', 'rule', 'categories' => fn ($query) => $query->orderBy('name'), 'categories.services' => fn ($query) => $query->orderBy('name')]),
        ]);
    }

    public function dialCode(Request $request, Country $country, RecordAudit $audit): RedirectResponse
    {
        $data = $request->validate(['dial_code' => ['nullable', 'regex:/^[1-9][0-9]{0,3}$/']]);
        $country->update(['dial_code' => $data['dial_code'] ?? null]);
        $audit('country.dial_code_saved', $country);

        return back()->with('status', 'Telephone code saved.');
    }

    public function storeGender(Request $request, Country $country, RecordAudit $audit): RedirectResponse
    {
        $request->merge(['slug' => Str::slug($request->string('gender')->toString())]);
        $data = $request->validate([
            'gender' => ['required', 'string', 'max:40'],
            'slug' => ['required', Rule::unique('gender_options', 'slug')->where('country_id', $country->id)],
        ]);
        $audit('gender_option.created', $country->genders()->create(['name' => $data['gender'], 'slug' => $data['slug'], 'enabled' => false]));

        return back()->with('status', 'Option added. It is off.');
    }

    public function toggleGender(Country $country, GenderOption $gender, RecordAudit $audit): RedirectResponse
    {
        $gender->update(['enabled' => ! $gender->enabled]);
        $audit($gender->enabled ? 'gender_option.enabled' : 'gender_option.disabled', $gender, ['country' => $country->iso_code]);

        return back()->with('status', $gender->name.($gender->enabled ? ' is on.' : ' is off. Listings using it are now hidden.'));
    }

    public function update(UpdateJurisdictionRequest $request, Country $country, UpdateJurisdictionRule $update): RedirectResponse
    {
        $update($country, $request->validated());

        return back()->with('status', 'Jurisdiction rules saved.');
    }
}
