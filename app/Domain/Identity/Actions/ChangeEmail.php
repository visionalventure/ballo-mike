<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Notifications\AccountAlreadyExists;
use App\Domain\Identity\Notifications\ConfirmNewEmail;
use App\Domain\Identity\Notifications\EmailChanged;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

/** Nothing changes until the new address proves it can receive mail. */
class ChangeEmail
{
    public function __construct(private RecordAudit $audit) {}

    public function request(User $user, string $email): void
    {
        ($this->audit)('account.email_change_requested', $user);

        // The page says the same either way, so it cannot be used to find out who has an account.
        if ($existing = User::where('email', $email)->first()) {
            if (! $existing->is($user)) {
                $existing->notify(new AccountAlreadyExists);
            }

            return;
        }

        Notification::route('mail', $email)->notify(new ConfirmNewEmail(URL::temporarySignedRoute('account.email.confirm', now()->addHour(), [
            // "from" makes an older link useless once the address has changed again.
            'token' => Crypt::encrypt(['user' => $user->id, 'from' => $user->email, 'to' => $email]),
        ])));
    }

    public function confirm(User $user, string $token): bool
    {
        /** @var array{user: string, from: string, to: string} $change */
        $change = Crypt::decrypt($token);

        if ($change['user'] !== $user->id || $change['from'] !== $user->email) {
            return false;
        }

        try {
            DB::transaction(function () use ($user, $change) {
                $user->forceFill(['email' => $change['to'], 'email_verified_at' => now()])->save();
                DB::table('password_reset_tokens')->where('email', $change['from'])->delete();
                ($this->audit)('account.email_changed', $user);
            });
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        Notification::route('mail', $change['from'])->notify(new EmailChanged);

        return true;
    }
}
