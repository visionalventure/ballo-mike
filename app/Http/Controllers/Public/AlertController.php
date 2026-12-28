<?php

namespace App\Http\Controllers\Public;

use App\Domain\Search\Models\SavedSearch;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** The signed link in an alert email. Opening it only asks; mail scanners follow links. */
class AlertController
{
    public function show(string $search): View
    {
        return view('search.stop', ['saved' => SavedSearch::findOrFail($search)]);
    }

    public function stop(string $search): RedirectResponse
    {
        SavedSearch::findOrFail($search)->update(['alerts' => false]);

        return redirect()->route('home')->with('status', 'Those emails are turned off.');
    }
}
