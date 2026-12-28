<?php

namespace App\Domain\Verification\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use App\Domain\Locations\Models\Country;
use App\Domain\Verification\DocumentStore;
use App\Domain\Verification\Models\Verification;
use App\Domain\Verification\Models\VerificationRequest;
use App\Domain\Verification\Notifications\IdentityCheckDecided;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** A person on the staff decides. Nothing here looks at the images. */
class DecideIdentityCheck
{
    public function __construct(private DocumentStore $store, private RecordAudit $audit) {}

    public function approve(VerificationRequest $request, User $reviewer, Carbon $bornOn, ?Carbon $documentExpiresOn): void
    {
        $this->decide($request, $reviewer, 'approved', null, function (User $user) use ($bornOn, $documentExpiresOn) {
            $age = (int) $bornOn->diffInYears(today());
            $minimum = max(18, (int) Country::with('rule')->find($user->country_id)?->rule->minimum_age);

            if ($bornOn->isFuture() || $age < $minimum) {
                throw ValidationException::withMessages(['born_on' => "This person is under {$minimum}. Do not approve. Use the under-age button."]);
            }

            if ($documentExpiresOn && $documentExpiresOn->isBefore(today())) {
                throw ValidationException::withMessages(['expires_on' => 'This document has expired. Reject the request.']);
            }

            $expires = now()->addDays((int) config('verification.valid_days'));
            if ($documentExpiresOn && $documentExpiresOn->endOfDay()->isBefore($expires)) {
                $expires = $documentExpiresOn->endOfDay();
            }

            // The ID is the authority on age. The check itself records only a capped age for the listing rules.
            $user->forceFill(['date_of_birth' => $bornOn->toDateString()])->save();

            foreach (['age' => min($age, 25), 'identity' => null] as $type => $ageOver) {
                Verification::create([
                    'subject_type' => $user->getMorphClass(), 'subject_id' => $user->id, 'type' => $type, 'status' => 'approved',
                    'provider' => 'in_house', 'verified_age_over' => $ageOver, 'verified_at' => now(), 'expires_at' => $expires,
                ]);
            }
        });
    }

    public function reject(VerificationRequest $request, User $reviewer, string $reason): void
    {
        $this->decide($request, $reviewer, 'rejected', $reason);
    }

    /** Closes the account and withdraws any earlier approval. */
    public function rejectAsUnderAge(VerificationRequest $request, User $reviewer): void
    {
        $this->decide($request, $reviewer, 'rejected', 'Under age.', function (User $user) {
            Verification::where('subject_type', $user->getMorphClass())->where('subject_id', $user->id)->update(['status' => 'revoked']);
            $user->forceFill(['suspended_at' => now()])->save();
            ($this->audit)('account.suspended_under_age', $user);
        });
    }

    /** @param  (Closure(User): void)|null  $effect */
    private function decide(VerificationRequest $request, User $reviewer, string $status, ?string $reason, ?Closure $effect = null): void
    {
        abort_if($request->user_id === $reviewer->id, 403, 'You cannot check your own documents.');

        [$user, $paths] = DB::transaction(function () use ($request, $reviewer, $status, $reason, $effect) {
            $locked = VerificationRequest::query()->lockForUpdate()->findOrFail($request->id);

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Someone has already dealt with this request.']);
            }

            $user = User::findOrFail($locked->user_id);
            if ($effect) {
                $effect($user);
            }

            $paths = $locked->documents;
            $locked->forceFill(['status' => $status, 'reason' => $reason, 'documents' => [], 'decided_by' => $reviewer->id, 'decided_at' => now()])->save();
            ($this->audit)('verification.'.$status, $locked, ['user_id' => $user->id]);

            return [$user, $paths];
        });

        // After commit, so a failed decision never loses the documents it was about.
        $this->store->delete($paths);
        $user->notify(new IdentityCheckDecided($status === 'approved'));
    }
}
