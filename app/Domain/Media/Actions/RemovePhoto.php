<?php

namespace App\Domain\Media\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Media\Models\Media;
use Illuminate\Support\Facades\Storage;

class RemovePhoto
{
    public function __construct(private RecordAudit $audit) {}

    /** The files go at once. The row stays, so the same picture is recognised if it returns. */
    public function __invoke(Media $media, string $status = 'removed', ?string $reason = null): void
    {
        abort_if($media->status === 'held', 404); // evidence is not the owner's to destroy

        $media->forceFill(['status' => $status, 'reason' => $reason])->save();
        self::deleteFiles($media);
        ($this->audit)('media.'.$status, $media);
    }

    public static function deleteFiles(Media $media): void
    {
        Storage::disk((string) config('media.disk'))->delete([
            $media->quarantinePath(),
            ...array_map(fn (string $variant) => $media->path($variant), array_keys((array) config('media.variants'))),
        ]);
    }
}
