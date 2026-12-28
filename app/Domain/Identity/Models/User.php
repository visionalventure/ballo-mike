<?php

namespace App\Domain\Identity\Models;

use App\Domain\Verification\Models\Verification;
use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property string $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $suspended_at
 * @property Carbon|null $last_seen_at
 * @property string|null $country_id
 * @property string|null $whatsapp_number
 * @property string|null $date_of_birth Y-m-d
 * @property Carbon|null $two_factor_confirmed_at
 */
class User extends Authenticatable implements MustVerifyEmailContract
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, HasUuids, MustVerifyEmail, Notifiable, TwoFactorAuthenticatable;

    protected string $guard_name = 'web';

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'whatsapp_number', 'date_of_birth', 'last_seen_at'];

    /** A freshly created model must answer for these without a reload (strict mode). */
    protected $attributes = [
        'email_verified_at' => null,
        'suspended_at' => null,
        'two_factor_secret' => null,
        'two_factor_recovery_codes' => null,
        'two_factor_confirmed_at' => null,
        'remember_token' => null,
        'country_id' => null,
        'whatsapp_number' => null,
        'account_type' => null,
        'date_of_birth' => null,
        'last_seen_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'adult_attested_at' => 'datetime',
            'suspended_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'password' => 'hashed',
            'whatsapp_number' => 'encrypted',
            'date_of_birth' => 'encrypted',
        ];
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function age(): ?int
    {
        return $this->date_of_birth ? Carbon::parse($this->date_of_birth)->age : null;
    }

    /** Staff have checked this person's age and identity, and the approval is still current. */
    public function isApproved(): bool
    {
        return Verification::query()->where('subject_type', $this->getMorphClass())->where('subject_id', $this->id)
            ->whereIn('type', ['age', 'identity'])->where('status', 'approved')
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->distinct()->count('type') === 2;
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }
}
