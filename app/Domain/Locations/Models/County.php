<?php

namespace App\Domain\Locations\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $name
 */
class County extends Model
{
    use HasUuids;

    protected $fillable = ['region_id', 'country_id', 'name'];
}
