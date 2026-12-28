<?php

namespace App\Domain\Verification\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * The result of a check, never the documents behind it. Phase 1 only reads these;
 * the provider workflow that creates them is Phase 2.
 *
 * @property string $type
 * @property string $status
 */
class Verification extends Model
{
    use HasUuids;

    protected $fillable = ['subject_type', 'subject_id', 'type', 'status', 'provider', 'verified_age_over', 'verified_at', 'expires_at'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime', 'expires_at' => 'datetime'];
    }
}
