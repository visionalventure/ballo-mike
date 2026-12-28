<?php

namespace App\Domain\Search\Models;

use App\Domain\Identity\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $user_id
 * @property string $name
 * @property array<string, string> $filters
 * @property bool $alerts
 * @property Carbon $alerted_until
 * @property User $user
 */
class SavedSearch extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'name', 'filters', 'alerts', 'alerted_until'];

    protected $attributes = ['alerts' => false];

    protected function casts(): array
    {
        return ['filters' => 'array', 'alerts' => 'boolean', 'alerted_until' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
