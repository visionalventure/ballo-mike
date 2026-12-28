<?php

namespace App\Http\Controllers\Account;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Media\Actions\RemovePhoto;
use App\Domain\Media\Actions\UploadPhoto;
use App\Domain\Media\Models\Media;
use App\Domain\Profiles\Models\Profile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PhotoController
{
    public function store(Request $request, Profile $profile, UploadPhoto $upload): RedirectResponse
    {
        Gate::authorize('update', $profile);
        $limits = 'dimensions:min_width='.config('media.min_dimension').',min_height='.config('media.min_dimension')
            .',max_width='.config('media.max_dimension').',max_height='.config('media.max_dimension');
        $data = $request->validate([
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('media.max_kilobytes'), $limits],
            'consent' => ['accepted'],
        ]);

        $upload($profile, $request->user(), $data['photo']);

        return back()->with('status', 'Photo received. It is checked before anyone else can see it.');
    }

    public function destroy(Profile $profile, Media $media, RemovePhoto $remove): RedirectResponse
    {
        Gate::authorize('update', $profile);
        $remove($media);

        return back()->with('status', 'Photo removed.');
    }

    /** The person shown agrees to a photo somebody else added. */
    public function allow(Profile $profile, Media $media, RecordAudit $audit): RedirectResponse
    {
        Gate::authorize('own', $profile);
        $media->forceFill(['owner_approved_at' => now()])->save();
        $audit('media.owner_allowed', $media);

        return back()->with('status', 'Photo allowed.');
    }

    public function main(Profile $profile, Media $media): RedirectResponse
    {
        Gate::authorize('update', $profile);
        $media->forceFill(['position' => 0])->save();
        Media::where('profile_id', $profile->id)->whereKeyNot($media->id)->increment('position');

        return back()->with('status', 'Main photo set.');
    }
}
