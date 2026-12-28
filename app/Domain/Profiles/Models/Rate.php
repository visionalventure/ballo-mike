<?php

namespace App\Domain\Profiles\Models;

use App\Domain\Profiles\Money;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $label
 * @property int $amount_minor
 * @property string $currency_code
 */
class Rate extends Model
{
    use HasUuids;

    protected $fillable = ['profile_id', 'label', 'amount_minor', 'currency_code'];

    public function formatted(): string
    {
        return $this->currency_code.' '.Money::toDecimal($this->amount_minor, $this->currency_code);
    }
}
