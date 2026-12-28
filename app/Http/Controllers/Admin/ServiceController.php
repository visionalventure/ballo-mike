<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Locations\Models\Country;
use App\Domain\Services\Models\Service;
use App\Domain\Services\Models\ServiceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceController
{
    public function store(Request $request, Country $country, ServiceCategory $category, RecordAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'service' => ['required', 'string', 'max:100', Rule::unique('services', 'name')->where('service_category_id', $category->id)],
        ]);
        $service = $category->services()->create(['name' => $data['service'], 'country_id' => $country->id]);
        $audit('service.created', $service, ['country' => $country->iso_code]);

        return back()->with('status', 'Service added.');
    }

    public function toggle(Country $country, ServiceCategory $category, Service $service, RecordAudit $audit): RedirectResponse
    {
        $service->update(['enabled' => ! $service->enabled]);
        $audit($service->enabled ? 'service.enabled' : 'service.disabled', $service, ['country' => $country->iso_code]);

        return back()->with('status', 'Service updated.');
    }
}
