<?php

namespace App\Domain\Safety\Models;

use App\Domain\Profiles\Models\Profile;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $profile_id
 * @property string $reason
 * @property string|null $details
 * @property string|null $reporter_email
 * @property string|null $outcome
 * @property Carbon|null $resolved_at
 * @property Carbon $created_at
 * @property Profile|null $profile
 */
class Report extends Model
{
    use HasUuids;

    public const REASONS = [
        'underage' => 'Someone may be under 18',
        'forced' => 'Someone may be forced or exploited',
        'not_consented' => 'This is me, or my photos, and I did not agree',
        'fake' => 'Fake, stolen or a scam',
        'other' => 'Something else',
    ];

    /** These hide the listing at once, before anyone has looked. */
    public const URGENT = ['underage', 'forced', 'not_consented'];

    protected $fillable = ['profile_id', 'reason', 'details', 'reporter_email'];

    protected $attributes = ['details' => null, 'reporter_email' => null, 'outcome' => null, 'resolved_at' => null];

    protected function casts(): array
    {
        return ['reporter_email' => 'encrypted', 'resolved_at' => 'datetime'];
    }

    /** @return BelongsTo<Profile, $this> */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class)->withTrashed();
    }

    public function isUrgent(): bool
    {
        return in_array($this->reason, self::URGENT, true);
    }
}
