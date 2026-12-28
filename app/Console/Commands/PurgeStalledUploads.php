<?php

namespace App\Console\Commands;

use App\Domain\Media\Actions\RemovePhoto;
use App\Domain\Media\Models\Media;
use Illuminate\Console\Command;

class PurgeStalledUploads extends Command
{
    protected $signature = 'media:purge';

    protected $description = 'Give up on uploads that could not be processed, and delete them.';

    public function handle(RemovePhoto $remove): int
    {
        Media::where('status', 'processing')->where('created_at', '<=', now()->subDays(2))
            ->each(fn (Media $media) => $remove($media, 'failed', 'This could not be processed. Please send it again.'));

        return self::SUCCESS;
    }
}
