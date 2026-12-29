<?php

namespace App\Console\Commands;

use App\Domain\Agencies\Models\Agency;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Notifications\WorkWaiting;
use App\Domain\Identity\Permission;
use App\Domain\Media\Models\Media;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\ProfileStatus;
use App\Domain\Safety\Models\Report;
use App\Domain\Verification\Models\VerificationRequest;
use Illuminate\Console\Command;

class RemindStaff extends Command
{
    protected $signature = 'staff:remind';

    protected $description = 'Email staff a count of what is waiting for them';

    public function handle(): int
    {
        $queues = [
            Permission::ModerateListings->value => [
                'Listings with open reports' => Report::whereNull('resolved_at')->distinct()->count('profile_id'),
                'Listings awaiting review' => Profile::where('status', ProfileStatus::PendingReview)->count(),
                'Photos awaiting review' => Media::where('status', 'pending')->count(),
                'Agencies awaiting review' => Agency::where('status', 'pending_review')->count(),
            ],
            Permission::ReviewVerifications->value => [
                'Identity checks waiting' => VerificationRequest::where('status', 'pending')->count(),
            ],
        ];

        $counts = [];

        foreach ($queues as $permission => $waiting) {
            foreach (User::permission($permission)->whereNull('suspended_at')->get() as $user) {
                $counts[$user->id] = ($counts[$user->id] ?? []) + array_filter($waiting);
            }
        }

        foreach (User::whereKey(array_keys(array_filter($counts)))->get() as $user) {
            $user->notify(new WorkWaiting($counts[$user->id]));
        }

        return self::SUCCESS;
    }
}
