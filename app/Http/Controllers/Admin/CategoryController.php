<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Locations\Models\Country;
use App\Domain\Services\Models\ServiceCategory;
use App\Http\Requests\StoreCategoryRequest;
use Illuminate\Http\RedirectResponse;

class CategoryController
{
    public function store(StoreCategoryRequest $request, Country $country, RecordAudit $audit): RedirectResponse
    {
        $category = $country->categories()->create($request->safe()->only(['name', 'slug']));
        $audit('category.created', $category, ['country' => $country->iso_code, 'slug' => $category->slug]);

        return back()->with('status', 'Category added. It is disabled until you enable it.');
    }

    public function toggle(Country $country, ServiceCategory $category, RecordAudit $audit): RedirectResponse
    {
        $category->update(['enabled' => ! $category->enabled]);
        $audit($category->enabled ? 'category.enabled' : 'category.disabled', $category, ['country' => $country->iso_code]);

        return back()->with('status', 'Category updated.');
    }
}
