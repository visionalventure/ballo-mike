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
 * @property string|null $display_name
 * @property string|null $city_id
 * @property string|null $description
 * @property Carbon $expires_at
 * @property Agency $agency
 */
class AgencyInvitation extends Model
{
    use HasUuids;

    protected $fillable = ['agency_id', 'email', 'kind', 'expires_at', 'display_name', 'city_id', 'description'];

    protected $attributes = ['display_name' => null, 'city_id' => null, 'description' => null];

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
