<?php

namespace App\Http\Controllers;

use App\Domain\Media\Models\Media;
use App\Domain\Profiles\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** The only way a picture leaves storage. */
class PhotoController
{
    public function __invoke(Request $request, Media $media, string $variant): Response
    {
        abort_unless(in_array($media->status, ['pending', 'approved'], true), 404);

        $public = $media->status === 'approved' && $media->owner_approved_at
            && Profile::query()->visibleToPublic()->whereKey($media->profile_id)->exists();

        if (! $public) {
            $profile = $media->profile()->first();
            abort_unless($request->user() && $profile && Gate::allows('view', $profile), 404);
        }

        $bytes = Storage::disk((string) config('media.disk'))->get($media->path($variant));
        abort_if($bytes === null, 404);

        return response($bytes, 200, [
            'Content-Type' => 'image/webp',
            // Short, so a takedown is effective within minutes.
            'Cache-Control' => $public ? 'public, max-age=300' : 'no-store, private',
        ]);
    }
}
