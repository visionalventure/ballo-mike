<?php

namespace App\Console\Commands;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Verification\DocumentStore;
use App\Domain\Verification\Models\VerificationRequest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeIdentityDocuments extends Command
{
    protected $signature = 'verification:purge';

    protected $description = 'Delete ID images that are no longer needed.';

    public function handle(DocumentStore $store, RecordAudit $audit): int
    {
        VerificationRequest::where('status', 'pending')->where('created_at', '<=', now()->subDays((int) config('verification.pending_days')))
            ->each(function (VerificationRequest $request) use ($store, $audit) {
                $paths = $request->documents;
                $request->forceFill(['status' => 'withdrawn', 'documents' => [], 'reason' => 'Not checked in time. Please send your documents again.'])->save();
                $store->delete($paths);
                $audit('verification.expired_unchecked', $request);
            });

        // Anything left behind by an interrupted deletion. The hour spares uploads in progress.
        $disk = Storage::disk((string) config('verification.disk'));
        $wanted = VerificationRequest::where('status', 'pending')->pluck('documents')->flatten()->flip();
        $store->delete(array_filter($disk->files('identity'), fn (string $path) => ! $wanted->has($path) && $disk->lastModified($path) < now()->subHour()->timestamp));

        return self::SUCCESS;
    }
}
