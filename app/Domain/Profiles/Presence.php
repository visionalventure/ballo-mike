<?php

namespace App\Domain\Profiles;

use App\Domain\Identity\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * "Online now", only for people who asked to be shown. Visitors learn yes or no, never a time,
 * and nothing is recorded about anyone who has not opted in.
 */
class Presence
{
    public const MINUTES = 15;

    public function seen(User $user): void
    {
        DB::table('users')->where('id', $user->id)
            ->where(fn ($q) => $q->whereNull('last_seen_at')->orWhere('last_seen_at', '<', now()->subMinute()))
            ->whereExists(fn ($q) => $q->from('profiles')->whereColumn('profiles.owner_id', 'users.id')
                ->where('show_online', true)->whereNull('deleted_at'))
            ->update(['last_seen_at' => now()]);
    }

    public function forget(User $user): void
    {
        DB::table('users')->where('id', $user->id)->update(['last_seen_at' => null]);
    }
}
