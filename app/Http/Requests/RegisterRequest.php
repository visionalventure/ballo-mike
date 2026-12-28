<?php

namespace App\Http\Requests;

use App\Domain\Content\Models\SitePage;
use App\Domain\Identity\Actions\PasswordRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class RegisterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => PasswordRules::get(),
            'adult' => ['accepted'],
            // Consent is asked for only once there is something to consent to.
            ...(SitePage::whereIn('slug', ['terms', 'privacy'])->where('published', true)->exists() ? ['terms' => ['accepted']] : []),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['adult.accepted' => 'You must be 18 or older to create an account.'];
    }
}
