<?php

namespace App\Http\Controllers\Account;

use App\Domain\Profiles\Models\Profile;
use App\Http\Controllers\Public\DirectoryController;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SavedController
{
    public function index(Request $request): View
    {
        // Only what is public right now: saving never keeps a hidden listing readable.
        return view('account.saved', [
            'listings' => Profile::query()->visibleToPublic()->with(DirectoryController::CARD)
                ->whereIn('profiles.id', DB::table('saved_profiles')->where('user_id', $request->user()->id)->select('profile_id'))
                ->orderBy('display_name')->paginate(24),
        ]);
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $profile = Profile::query()->visibleToPublic()->where('slug', $slug)->firstOrFail();
        DB::table('saved_profiles')->insertOrIgnore(['user_id' => $request->user()->id, 'profile_id' => $profile->id]);

        return back()->with('status', 'Saved.');
    }

    public function destroy(Request $request, string $slug): RedirectResponse
    {
        DB::table('saved_profiles')->where('user_id', $request->user()->id)
            ->whereIn('profile_id', Profile::query()->where('slug', $slug)->select('id'))->delete();

        return back()->with('status', 'Removed.');
    }
}
