<?php

namespace App\Domain\Profiles\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $name
 * @property bool $enabled
 */
class GenderOption extends Model
{
    use HasUuids;

    /**
     * What each new country starts with; staff change them per country. Gay and
     * Transsexual start off because publishing them is dangerous in some countries.
     */
    public const DEFAULTS = [
        ['name' => 'Female', 'slug' => 'female', 'enabled' => true, 'position' => 0],
        ['name' => 'Male', 'slug' => 'male', 'enabled' => true, 'position' => 1],
        ['name' => 'Couple', 'slug' => 'couple', 'enabled' => true, 'position' => 2],
        ['name' => 'Gay', 'slug' => 'gay', 'enabled' => false, 'position' => 3],
        ['name' => 'Transsexual', 'slug' => 'transsexual', 'enabled' => false, 'position' => 4],
    ];

    protected $fillable = ['name', 'slug', 'enabled', 'position'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }
}
