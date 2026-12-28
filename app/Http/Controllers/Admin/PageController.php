<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Content\Models\SitePage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PageController
{
    public function index(): View
    {
        return view('admin.pages.index', ['pages' => SitePage::all()->keyBy('slug')]);
    }

    public function edit(string $slug): View
    {
        abort_unless(isset(SitePage::SLUGS[$slug]), 404);

        return view('admin.pages.edit', ['slug' => $slug, 'page' => SitePage::where('slug', $slug)->first()]);
    }

    public function update(Request $request, string $slug, RecordAudit $audit): RedirectResponse
    {
        abort_unless(isset(SitePage::SLUGS[$slug]), 404);
        $data = $request->validate(['body' => ['required', 'string', 'max:50000']]);

        $page = SitePage::where('slug', $slug)->first();
        // A new version number whenever the wording changes, so consent records stay meaningful.
        $version = $page ? $page->version + (int) ($page->body !== $data['body']) : 1;
        $page = SitePage::updateOrCreate(['slug' => $slug], [
            'title' => SitePage::SLUGS[$slug], 'body' => $data['body'],
            'version' => $version, 'published' => $request->boolean('published'),
        ]);
        $audit('page.saved', $page, ['slug' => $slug, 'version' => $version, 'published' => $page->published]);

        return redirect()->route('admin.pages.index')->with('status', 'Page saved.');
    }
}
