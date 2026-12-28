<?php

namespace App\Http\Requests;

use App\Domain\Content\Models\SitePage;
use App\Domain\Identity\AccountType;
use App\Domain\Locations\Models\City;
use App\Domain\Locations\Models\Country;
use App\Domain\Profiles\Models\GenderOption;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function type(): AccountType
    {
        return AccountType::from((string) $this->route('type'));
    }

    protected function prepareForValidation(): void
    {
        $number = preg_replace('/[\s().-]+/', '', (string) $this->input('whatsapp_number'));
        $code = preg_replace('/\D/', '', (string) $this->input('dial_code'));

        if ($number !== '' && ! str_starts_with($number, '+') && $code !== '') {
            $number = '+'.$code.ltrim($number, '0');
        }

        [$day, $month, $year] = [(int) $this->input('dob_day'), (int) $this->input('dob_month'), (int) $this->input('dob_year')];

        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
            'whatsapp_number' => $number,
            'date_of_birth' => checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $country = (string) $this->input('country_id');
        $rules = [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', Password::min(8), 'max:200'],
            'adult' => ['accepted'],
            'country_id' => ['bail', 'required', 'uuid', function (string $attribute, mixed $value, Closure $fail) {
                if (! Country::query()->available()->whereKey($value)->exists()) {
                    $fail('Choose a country where the directory is open.');
                }
            }],
            'whatsapp_number' => ['required', 'regex:/^\+[1-9]\d{6,14}$/'],
            // Consent is asked for only once there is something to consent to.
            ...(SitePage::whereIn('slug', ['terms', 'privacy'])->where('published', true)->exists() ? ['terms' => ['accepted']] : []),
        ];

        if ($this->type() !== AccountType::Profile) {
            return [...$rules, 'name' => ['required', 'string', 'max:100']];
        }

        return [
            ...$rules,
            'display_name' => ['required', 'string', 'max:60'],
            'gender_option_id' => ['bail', 'required', 'uuid', function (string $attribute, mixed $value, Closure $fail) use ($country) {
                if (! Str::isUuid($country) || ! GenderOption::where('country_id', $country)->where('enabled', true)->whereKey($value)->exists()) {
                    $fail('Choose one of the options for your country.');
                }
            }],
            'date_of_birth' => ['bail', 'required', function (string $attribute, mixed $value, Closure $fail) use ($country) {
                $rule = Str::isUuid($country) ? Country::with('rule')->find($country)?->rule : null;
                $minimum = max(18, (int) $rule?->minimum_age);

                if (Carbon::parse($value)->isAfter(today()->subYears($minimum))) {
                    $fail("You must be {$minimum} or older.");
                }
            }],
            'city_id' => ['bail', 'required', 'uuid', function (string $attribute, mixed $value, Closure $fail) use ($country) {
                if (! Str::isUuid($country) || ! City::where('country_id', $country)->whereKey($value)->exists()) {
                    $fail('Choose a city in your country.');
                }
            }],
            'calls' => ['boolean'],
            'description' => ['nullable', 'string', 'max:4000'],
            'service_ids' => ['array', 'max:30'],
            'service_ids.*' => ['uuid', 'distinct'],
            'rates' => ['array', 'max:10'],
            'rates.*.label' => ['nullable', 'string', 'max:40'],
            'rates.*.amount' => ['nullable', 'string', 'max:20'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'adult.accepted' => 'You must be 18 or older to create an account.',
            'whatsapp_number.regex' => 'Choose the country code, or start the number with + and the code.',
            'date_of_birth.required' => 'Enter your full date of birth.',
        ];
    }
}
