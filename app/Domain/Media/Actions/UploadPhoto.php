<?php

namespace App\Domain\Media\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use App\Domain\Media\Jobs\ProcessPhoto;
use App\Domain\Media\Models\Media;
use App\Domain\Profiles\Models\Profile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UploadPhoto
{
    public function __construct(private RecordAudit $audit) {}

    public function __invoke(Profile $profile, User $actor, UploadedFile $file): Media
    {
        Gate::forUser($actor)->authorize('update', $profile);

        if (! $profile->status->isEditable()) {
            throw ValidationException::withMessages(['photo' => 'Photos cannot be added to this listing now.']);
        }

        $bytes = (string) $file->getContent();

        return DB::transaction(function () use ($profile, $actor, $bytes) {
            Profile::query()->lockForUpdate()->findOrFail($profile->id);
            $current = Media::where('profile_id', $profile->id)->whereIn('status', ['processing', 'pending', 'approved']);

            if ($current->count() >= (int) config('media.max_per_listing')) {
                throw ValidationException::withMessages(['photo' => 'This listing has as many photos as it can hold.']);
            }

            $media = Media::create([
                'profile_id' => $profile->id, 'uploaded_by' => $actor->id, 'sha256' => hash('sha256', $bytes),
                'position' => (int) Media::where('profile_id', $profile->id)->max('position') + 1,
                // A photo someone else adds waits for the person it shows.
                'owner_approved_at' => $actor->id === $profile->owner_id ? now() : null,
            ]);
            Storage::disk((string) config('media.disk'))->put($media->quarantinePath(), Crypt::encryptString($bytes))
                || throw new \RuntimeException('Could not store the upload.');
            DB::table('consent_logs')->insert([
                'id' => (string) Str::uuid7(), 'user_id' => $actor->id, 'document' => 'photo_upload',
                'version' => 1, 'created_at' => now(),
            ]);
            ($this->audit)('media.uploaded', $media, actorId: $actor->id);
            ProcessPhoto::dispatch($media->id);

            return $media;
        });
    }
}
