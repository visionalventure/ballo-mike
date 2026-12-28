<?php

namespace App\Domain\Media\Models;

use App\Domain\Profiles\Models\Profile;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A listing photo. Files are named after the id, so rows never hold paths.
 *
 * @property string $id
 * @property string $profile_id
 * @property string|null $uploaded_by
 * @property string $status
 * @property string|null $reason
 * @property string $sha256
 * @property string|null $duplicate_of
 * @property Carbon|null $owner_approved_at
 * @property Profile $profile
 */
class Media extends Model
{
    use HasUuids;

    protected $table = 'media';

    protected $fillable = ['profile_id', 'uploaded_by', 'sha256', 'position', 'owner_approved_at'];

    protected $attributes = [
        'status' => 'processing', 'reason' => null, 'phash' => null, 'duplicate_of' => null,
        'width' => null, 'height' => null, 'owner_approved_at' => null,
    ];

    protected function casts(): array
    {
        return ['owner_approved_at' => 'datetime', 'decided_at' => 'datetime'];
    }

    /** @return BelongsTo<Profile, $this> */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function quarantinePath(): string
    {
        return "media/quarantine/{$this->id}.enc";
    }

    public function path(string $variant): string
    {
        return "media/{$this->id}/{$variant}.webp";
    }

    public function url(string $variant = 'card'): string
    {
        return route('photo', [$this->id, $variant]);
    }
}
