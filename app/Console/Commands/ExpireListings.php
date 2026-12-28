<?php

namespace App\Console\Commands;

use App\Domain\Profiles\Actions\TransitionProfile;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\ProfileStatus;
use Illuminate\Console\Command;

class ExpireListings extends Command
{
    protected $signature = 'listings:expire';

    protected $description = 'Move published listings past their end date to expired.';

    public function handle(TransitionProfile $transition): int
    {
        // The public scope already hides them; this records the state change.
        Profile::where('status', ProfileStatus::Published)->where('expires_at', '<=', now())
            ->each(fn (Profile $profile) => $transition($profile, ProfileStatus::Expired, null));

        return self::SUCCESS;
    }
}
