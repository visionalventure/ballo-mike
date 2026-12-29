<?php

namespace App\Domain\Safety\Models;

use Illuminate\Database\Eloquent\Model;

/** Where to turn in one country. Staff only; nothing here is filled in by the application. */
class CountrySafety extends Model
{
    public const FIELDS = [
        'emergency_number' => 'Emergency number',
        'police_unit' => 'Police unit',
        'child_hotline' => 'Child abuse hotline',
        'trafficking_line' => 'Anti-trafficking line',
        'legal_duty' => 'Legal duty to report, and deadline',
        'evidence_retention' => 'How long to keep evidence',
    ];

    protected $table = 'country_safety';

    protected $primaryKey = 'country_id';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['country_id', 'emergency_number', 'police_unit', 'child_hotline', 'trafficking_line', 'legal_duty', 'evidence_retention'];
}
