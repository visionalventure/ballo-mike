<?php

namespace App\Domain\Content\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Operator-written documents. Nothing is shown until the operator publishes it.
 *
 * @property string $slug
 * @property string $title
 * @property string $body
 * @property int $version
 * @property bool $published
 */
class SitePage extends Model
{
    use HasUuids;

    public const SLUGS = ['terms' => 'Terms of service', 'privacy' => 'Privacy policy', 'contact' => 'Contact'];

    protected $fillable = ['slug', 'title', 'body', 'version', 'published'];

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }
}
