<?php

namespace App\Domain\Verification\Models;

use App\Domain\Identity\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $user_id
 * @property string $status
 * @property string|null $reason
 * @property array<string, string> $documents
 * @property Carbon $created_at
 */
class VerificationRequest extends Model
{
    use HasUuids;

    public const KINDS = ['id_front' => 'ID, front', 'id_back' => 'ID, back', 'photo_with_id' => 'Person holding the ID'];

    protected $fillable = ['user_id', 'documents'];

    protected $attributes = ['status' => 'pending', 'reason' => null, 'decided_by' => null, 'decided_at' => null];

    protected function casts(): array
    {
        return ['documents' => 'array', 'decided_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
