<?php

namespace App\Domain\Media\Jobs;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Media\Models\Media;
use App\Domain\Media\Picture;
use App\Domain\Media\Scanning\Scanner;
use App\Domain\Media\Scanning\ScannerUnavailable;
use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/** Quarantine → scan → redraw → resize → hash → human review. Nothing skips a step. */
class ProcessPhoto implements ShouldQueue
{
    use Queueable;

    public int $tries = 0;

    public int $maxExceptions = 2;

    public int $timeout = 60;

    public function __construct(public string $mediaId)
    {
        $this->onQueue('media');
        $this->afterCommit();
    }

    public function retryUntil(): DateTimeInterface
    {
        return now()->addDay();
    }

    public function handle(Scanner $scanner, RecordAudit $audit): void
    {
        $media = Media::find($this->mediaId);

        if (! $media || $media->status !== 'processing') {
            return;
        }

        $disk = Storage::disk((string) config('media.disk'));
        $encrypted = $disk->get($media->quarantinePath());

        if ($encrypted === null) {
            $this->refuse($media, 'The upload was lost. Please send it again.', $audit);

            return;
        }

        $bytes = Crypt::decryptString($encrypted);

        try {
            $clean = $scanner->isClean($bytes);
        } catch (ScannerUnavailable) {
            $this->release(60); // stays in quarantine until there is a verdict

            return;
        }

        if (! $clean) {
            $this->refuse($media, 'The file failed the security scan.', $audit);

            return;
        }

        $image = Picture::load($bytes);

        if ($image === null) {
            $this->refuse($media, 'The file is not a readable JPEG, PNG or WebP picture.', $audit);

            return;
        }

        $large = Picture::fit($image, (int) config('media.variants.large'));

        foreach ((array) config('media.variants') as $variant => $side) {
            $disk->put($media->path($variant), Picture::encode(Picture::fit($large, (int) $side), 'webp'));
        }

        $hash = Picture::differenceHash($large);
        $media->forceFill([
            'status' => 'pending', 'phash' => $hash, 'width' => imagesx($large), 'height' => imagesy($large),
            'duplicate_of' => $this->copyOf($media, $hash),
        ])->save();

        $disk->delete($media->quarantinePath()); // the original, with its metadata, is not kept
        $audit('media.processed', $media, actorId: $media->uploaded_by);
    }

    /** A matching picture on someone else's listing, which may mean a stolen photo. */
    private function copyOf(Media $media, int $hash): ?string
    {
        $owner = $media->profile()->withTrashed()->value('owner_id');

        return Media::query()->whereKeyNot($media->id)
            ->whereHas('profile', fn ($profile) => $profile->withTrashed()->where('owner_id', '!=', $owner))
            ->where(function ($query) use ($media, $hash) {
                $query->where('sha256', $media->sha256);
                // A flat picture hashes to zero and would match every other flat one.
                if ($hash !== 0) {
                    $query->orWhereRaw('bit_count((phash # ?)::bit(64)) <= ?', [$hash, (int) config('media.duplicate_distance')]);
                }
            })
            ->value('id');
    }

    private function refuse(Media $media, string $reason, RecordAudit $audit): void
    {
        $media->forceFill(['status' => 'failed', 'reason' => $reason])->save();
        Storage::disk((string) config('media.disk'))->delete($media->quarantinePath());
        $audit('media.refused', $media, ['reason' => $reason], $media->uploaded_by);
    }
}
