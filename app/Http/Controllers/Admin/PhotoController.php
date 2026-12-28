<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Media\Actions\DecidePhoto;
use App\Domain\Media\Models\Media;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PhotoController
{
    public function index(): View
    {
        return view('admin.photos.index', [
            'photos' => Media::with(['profile.country', 'profile.owner'])->where('status', 'pending')->oldest()->paginate(12),
            'stuck' => Media::where('status', 'processing')->where('created_at', '<', now()->subMinutes(10))->count(),
        ]);
    }

    public function decide(Request $request, Media $media, DecidePhoto $decide): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject,hold'],
            'reason' => ['required_unless:decision,approve', 'nullable', 'string', 'max:1000'],
        ]);
        $decide($media, $request->user(), $data['decision'], $data['reason'] ?? null);

        return back()->with('status', 'Decision recorded.');
    }
}
