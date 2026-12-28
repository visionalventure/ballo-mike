<?php

namespace App\Domain\Profiles\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string|null $from_status
 * @property string $to_status
 * @property string|null $reason
 * @property Carbon $created_at
 */
class StatusHistory extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'profile_status_history';

    protected $fillable = ['profile_id', 'from_status', 'to_status', 'actor_id', 'reason'];
}
