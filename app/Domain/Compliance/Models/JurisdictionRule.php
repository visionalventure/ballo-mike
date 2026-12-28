<?php

namespace App\Domain\Compliance\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property bool $enabled
 * @property string $legal_status
 * @property string|null $approval_reference
 * @property Carbon|null $reviewed_on
 * @property Carbon|null $next_review_on
 * @property string|null $policy_version
 * @property int $minimum_age
 * @property list<string> $required_verifications
 * @property string|null $prohibited_categories
 * @property string|null $privacy_requirements
 * @property int|null $retention_days
 */
class JurisdictionRule extends Model
{
    use HasUuids;

    public const VERIFICATIONS = ['email', 'age', 'identity', 'business', 'listing'];

    protected $fillable = [
        'enabled', 'legal_status', 'approval_reference', 'reviewed_on', 'next_review_on', 'policy_version',
        'minimum_age', 'required_verifications', 'prohibited_categories', 'privacy_requirements', 'retention_days',
    ];

    protected $attributes = [
        'enabled' => false,
        'legal_status' => 'pending',
        'minimum_age' => 18,
        'required_verifications' => '["age","identity"]',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'reviewed_on' => 'date',
            'next_review_on' => 'date',
            'required_verifications' => 'array',
        ];
    }
}
