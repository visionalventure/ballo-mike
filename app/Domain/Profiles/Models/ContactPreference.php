<?php

namespace App\Domain\Profiles\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $method
 * @property string $value
 * @property bool $is_public
 */
class ContactPreference extends Model
{
    use HasUuids;

    public const METHODS = ['phone' => 'Phone', 'whatsapp' => 'WhatsApp', 'email' => 'Email'];

    protected $table = 'profile_contact_preferences';

    protected $fillable = ['profile_id', 'method', 'value', 'is_public'];

    protected $hidden = ['value'];

    protected function casts(): array
    {
        return ['value' => 'encrypted', 'is_public' => 'boolean'];
    }
}
