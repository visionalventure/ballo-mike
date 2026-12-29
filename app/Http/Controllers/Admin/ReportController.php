<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Profiles\Models\Profile;
use App\Domain\Safety\Actions\ResolveReports;
use App\Domain\Safety\Models\CountrySafety;
use App\Domain\Safety\Models\Report;
use App\Domain\Safety\Models\SafetyContact;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController
{
    public function index(): View
    {
        $urgent = "'".implode("','", Report::URGENT)."'";

        return view('admin.reports.index', [
            'contacts' => SafetyContact::all()->keyBy('role'),
            'safety' => CountrySafety::all()->keyBy('country_id'),
            // One entry per listing, serious ones first, then the longest waiting.
            'queue' => Report::query()->whereNull('resolved_at')->groupBy('profile_id')
                ->selectRaw("profile_id, bool_or(reason in ({$urgent})) as urgent, min(created_at) as first_at")
                ->orderByDesc('urgent')->orderBy('first_at')->paginate(20),
            'reports' => Report::with('profile.country')->whereNull('resolved_at')->oldest()->get()->groupBy('profile_id'),
        ]);
    }

    public function decide(Request $request, string $profile, ResolveReports $resolve): RedirectResponse
    {
        $data = $request->validate([
            'outcome' => ['required', Rule::in(ResolveReports::OUTCOMES)],
            'reason' => ['required_unless:outcome,dismissed', 'nullable', 'string', 'max:1000'],
        ]);
        $resolve(Profile::withTrashed()->findOrFail($profile), $request->user(), $data['outcome'], $data['reason'] ?? null);

        return redirect()->route('admin.reports.index')->with('status', 'Decision recorded.');
    }
}
