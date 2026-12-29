<?php

namespace App\Domain\Media\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Notifications\DecisionNotice;
use App\Domain\Media\Models\Media;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DecidePhoto
{
    public function __construct(private RecordAudit $audit, private RemovePhoto $remove) {}

    public function __invoke(Media $media, User $moderator, string $decision, ?string $reason): void
    {
        abort_if($media->profile()->withTrashed()->value('owner_id') === $moderator->id, 403, 'You cannot moderate your own photo.');

        DB::transaction(function () use ($media, $moderator, $decision, $reason) {
            $locked = Media::query()->lockForUpdate()->findOrFail($media->id);
            $allowed = $decision === 'approve' ? ['pending'] : ['pending', 'approved'];

            if (! in_array($locked->status, $allowed, true)) {
                throw ValidationException::withMessages(['status' => 'This photo has already been dealt with.']);
            }

            $locked->forceFill(['decided_by' => $moderator->id, 'decided_at' => now()]);

            if ($decision === 'approve') {
                $locked->forceFill(['status' => 'approved'])->save();
                ($this->audit)('media.approved', $locked);
            } elseif ($decision === 'reject') {
                ($this->remove)($locked, 'rejected', $reason);
                $profile = $locked->profile()->withTrashed()->firstOrFail();
                $profile->owner()->firstOrFail()->notify(new DecisionNotice('One of your photos was not accepted', route('account.listings.edit', $profile->id)));
            } else {
                $this->hold($locked, $reason);
            }
        });
    }

    /**
     * A possible child, coercion or non-consensual image: nobody can view it, the files are kept
     * for the authorities, and the account is closed pending investigation.
     */
    private function hold(Media $media, ?string $reason): void
    {
        $media->forceFill(['status' => 'held', 'reason' => $reason])->save();
        $owner = User::findOrFail($media->profile()->withTrashed()->value('owner_id'));
        $owner->forceFill(['suspended_at' => now()])->save();
        ($this->audit)('media.held', $media, ['user_id' => $owner->id]);
    }
}
