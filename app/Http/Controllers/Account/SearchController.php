<?php

namespace App\Http\Controllers\Account;

use App\Domain\Search\Criteria;
use App\Domain\Search\Models\SavedSearch;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SearchController
{
    public function index(Request $request): View
    {
        return view('search.saved', ['searches' => SavedSearch::where('user_id', $request->user()->id)->latest()->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'alerts' => ['nullable', 'boolean']]);
        $filters = Criteria::from($request->all())->toArray();

        if (SavedSearch::where('user_id', $request->user()->id)->count() >= (int) config('search.max_saved')) {
            throw ValidationException::withMessages(['name' => 'You have saved as many searches as you can. Delete one first.']);
        }

        SavedSearch::create(['user_id' => $request->user()->id, 'name' => $data['name'], 'filters' => $filters,
            'alerts' => $request->boolean('alerts'), 'alerted_until' => now()]);

        return redirect()->route('account.searches')->with('status', 'Search saved.');
    }

    public function update(Request $request, string $search): RedirectResponse
    {
        $saved = $this->own($request, $search);
        // Turning alerts on starts from now, not from when the search was saved.
        $saved->update(['alerts' => ! $saved->alerts, 'alerted_until' => now()]);

        return back()->with('status', $saved->alerts ? 'Email alerts on.' : 'Email alerts off.');
    }

    public function destroy(Request $request, string $search): RedirectResponse
    {
        $this->own($request, $search)->delete();

        return back()->with('status', 'Saved search deleted.');
    }

    private function own(Request $request, string $id): SavedSearch
    {
        return SavedSearch::where('user_id', $request->user()->id)->findOrFail($id);
    }
}
