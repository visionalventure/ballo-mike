<?php

namespace App\Domain\Safety\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $role
 * @property string $name
 * @property string|null $phone
 * @property string|null $email
 */
class SafetyContact extends Model
{
    use HasUuids;

    public const ROLES = [
        'lead' => 'Safety lead',
        'deputy' => 'Deputy',
        'operator' => 'Technical operator',
        'lawyer' => 'Lawyer',
    ];

    /** Emailed, along with moderators, when a serious report arrives. */
    public const ALERTED = ['lead', 'deputy'];

    protected $fillable = ['role', 'name', 'phone', 'email'];

    protected $attributes = ['phone' => null, 'email' => null];

    protected function casts(): array
    {
        return ['name' => 'encrypted', 'phone' => 'encrypted', 'email' => 'encrypted'];
    }
}
