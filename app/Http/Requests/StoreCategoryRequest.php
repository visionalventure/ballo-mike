<?php

namespace App\Http\Requests;

use App\Domain\Identity\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ManageCategories->value);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => Str::slug((string) $this->input('name'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', Rule::unique('service_categories', 'slug')->where('country_id', $this->route('country')->id)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['slug.unique' => 'That category already exists for this country.', 'slug.required' => 'Use a name with letters or numbers.'];
    }
}
