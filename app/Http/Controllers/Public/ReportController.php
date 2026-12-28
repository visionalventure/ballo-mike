<?php

namespace App\Http\Controllers\Public;

use App\Domain\Profiles\Models\Profile;
use App\Domain\Safety\Actions\FileReport;
use App\Domain\Safety\Models\Report;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController
{
    public function create(string $slug): View
    {
        return view('safety.report', ['profile' => Profile::query()->visibleToPublic()->where('slug', $slug)->firstOrFail()]);
    }

    public function store(Request $request, string $slug, FileReport $file): RedirectResponse
    {
        $profile = Profile::query()->visibleToPublic()->where('slug', $slug)->firstOrFail();
        $file($profile, $request->validate([
            'reason' => ['required', Rule::in(array_keys(Report::REASONS))],
            'details' => ['nullable', 'string', 'max:2000'],
            'reporter_email' => ['nullable', 'email', 'max:255'],
        ]));

        return redirect()->route('safety')->with('status', 'Thank you. Your report has been sent to our moderators.');
    }
}
