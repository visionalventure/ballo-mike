<?php

namespace App\Http\Requests;

use App\Domain\Content\Models\SitePage;
use App\Domain\Identity\Actions\PasswordRules;
use App\Domain\Locations\Models\Country;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class RegisterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
            'whatsapp_number' => preg_replace('/[\s().-]+/', '', (string) $this->input('whatsapp_number')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => PasswordRules::get(),
            'country_id' => ['bail', 'required', 'uuid', function (string $attribute, mixed $value, Closure $fail) {
                if (! Country::query()->available()->whereKey($value)->exists()) {
                    $fail('Choose a country where the directory is open.');
                }
            }],
            'whatsapp_number' => ['required', 'regex:/^\+[1-9]\d{6,14}$/'],
            'adult' => ['accepted'],
            // Consent is asked for only once there is something to consent to.
            ...(SitePage::whereIn('slug', ['terms', 'privacy'])->where('published', true)->exists() ? ['terms' => ['accepted']] : []),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'adult.accepted' => 'You must be 18 or older to create an account.',
            'whatsapp_number.regex' => 'Start with + and your country code, for example +1 555 010 0123.',
        ];
    }
}
