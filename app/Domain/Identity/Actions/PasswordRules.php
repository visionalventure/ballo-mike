<?php

namespace App\Domain\Identity\Actions;

use Illuminate\Validation\Rules\Password;

class PasswordRules
{
    /** @return list<mixed> */
    public static function get(): array
    {
        return ['required', 'string', Password::min(12), 'max:200', 'confirmed'];
    }
}
