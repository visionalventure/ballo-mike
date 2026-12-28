<?php

namespace App\Http\Requests;

use App\Domain\Identity\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreCountryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ManageCountries->value);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'iso_code' => Str::upper(trim((string) $this->input('iso_code'))),
            'currency_code' => Str::upper(trim((string) $this->input('currency_code'))),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'iso_code' => ['required', 'regex:/^[A-Z]{2}$/', 'unique:countries,iso_code'],
            'name' => ['required', 'string', 'max:100'],
            'currency_code' => ['required', 'regex:/^[A-Z]{3}$/'],
            'dial_code' => ['nullable', 'regex:/^[1-9][0-9]{0,3}$/'],
        ];
    }
}
