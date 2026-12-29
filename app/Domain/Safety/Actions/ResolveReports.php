<?php

namespace App\Domain\Safety\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use App\Domain\Media\Models\Media;
use App\Domain\Profiles\Actions\TransitionProfile;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\ProfileStatus;
use App\Domain\Safety\Models\Report;
use Illuminate\Support\Facades\DB;

/** One decision closes every open report about a listing. */
class ResolveReports
{
    public const OUTCOMES = ['dismissed', 'removed', 'account_closed'];

    public function __construct(private RecordAudit $audit, private TransitionProfile $transition) {}

    public function __invoke(Profile $profile, User $moderator, string $outcome, ?string $reason): void
    {
        abort_if($profile->owner_id === $moderator->id || ($profile->agency_id && DB::table('agency_members')
            ->where('agency_id', $profile->agency_id)->where('user_id', $moderator->id)->exists()),
            403, 'You cannot decide reports about your own listing.');

        DB::transaction(function () use ($profile, $moderator, $outcome, $reason) {
            $locked = Profile::withTrashed()->lockForUpdate()->findOrFail($profile->id);

            if ($outcome === 'dismissed') {
                $locked->forceFill(['hidden_at' => null])->save();
            } else {
                // Suspending tells the owner why and can be undone from the review queue. A listing
                // that cannot be suspended from its current state stays hidden instead.
                $canSuspend = in_array('moderator', $locked->status->transitions()[ProfileStatus::Suspended->value] ?? [], true);

                if ($canSuspend) {
                    ($this->transition)($locked, ProfileStatus::Suspended, $moderator, $reason);
                    $locked->refresh();
                }

                $locked->forceFill(['hidden_at' => $canSuspend && $outcome === 'removed' ? null : now()])->save();
            }

            if ($outcome === 'account_closed') {
                // Nobody can view these, but the files are kept for the authorities.
                Media::where('profile_id', $locked->id)->whereIn('status', ['processing', 'pending', 'approved'])
                    ->update(['status' => 'held', 'reason' => $reason]);
                User::findOrFail($locked->owner_id)->forceFill(['suspended_at' => now()])->save();
            }

            // The reporter may be needed by the authorities when an account is closed.
            $forget = $outcome === 'account_closed' ? [] : ['reporter_email' => null];
            Report::where('profile_id', $locked->id)->whereNull('resolved_at')->update([
                'outcome' => $outcome, 'resolved_by' => $moderator->id, 'resolved_at' => now(),
            ] + $forget);
            ($this->audit)('report.'.$outcome, $locked);
        });
    }
}
