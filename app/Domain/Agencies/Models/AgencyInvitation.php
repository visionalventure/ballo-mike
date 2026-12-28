<?php

namespace App\Domain\Agencies\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $agency_id
 * @property string $email
 * @property string $kind
 * @property Carbon $expires_at
 * @property Agency $agency
 */
class AgencyInvitation extends Model
{
    use HasUuids;

    protected $fillable = ['agency_id', 'email', 'kind', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    /** @return BelongsTo<Agency, $this> */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }
}
