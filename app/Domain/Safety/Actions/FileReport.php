<?php

namespace App\Domain\Safety\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Permission;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Safety\Models\Report;
use App\Domain\Safety\Models\SafetyContact;
use App\Domain\Safety\Notifications\UrgentReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** Anyone may report, with no account. */
class FileReport
{
    /** A listing a moderator has just cleared is not hidden again by the next anonymous report. */
    private const CLEARED_DAYS = 30;

    public function __construct(private RecordAudit $audit) {}

    /** @param array{reason: string, details?: string|null, reporter_email?: string|null} $data */
    public function __invoke(Profile $profile, array $data): Report
    {
        return DB::transaction(function () use ($profile, $data) {
            $report = Report::create($data + ['profile_id' => $profile->id]);
            ($this->audit)('report.filed', $profile, ['reason' => $report->reason]);

            if (! $report->isUrgent()) {
                return $report;
            }

            $cleared = Report::where('profile_id', $profile->id)->where('outcome', 'dismissed')
                ->where('resolved_at', '>', now()->subDays(self::CLEARED_DAYS))->exists();

            if (! $cleared && ! $profile->hidden_at) {
                $profile->forceFill(['hidden_at' => now()])->save();
                ($this->audit)('listing.hidden_by_report', $profile);
            }

            $moderators = User::permission(Permission::ModerateListings->value)->whereNull('suspended_at')->get();
            Notification::send($moderators, new UrgentReport);

            // The safety lead and deputy hear about it even if they have no moderator account.
            SafetyContact::whereIn('role', SafetyContact::ALERTED)->get()->pluck('email')->filter()
                ->map(fn (mixed $email) => mb_strtolower((string) $email))->unique()
                ->diff($moderators->pluck('email')->map(fn (mixed $email) => mb_strtolower((string) $email)))
                ->each(fn (string $email) => Notification::route('mail', $email)->notify(new UrgentReport));

            return $report;
        });
    }
}
