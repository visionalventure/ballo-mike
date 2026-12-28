<?php

namespace App\Http\Requests;

use App\Domain\Compliance\Models\JurisdictionRule;
use App\Domain\Identity\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJurisdictionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ManageCountries->value);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['enabled' => $this->boolean('enabled')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $enabling = $this->boolean('enabled');
        $needed = [Rule::requiredIf($enabling), 'nullable'];

        return [
            'enabled' => ['boolean'],
            'legal_status' => ['required', Rule::in($enabling ? ['approved'] : ['pending', 'approved', 'rejected'])],
            'approval_reference' => [...$needed, 'string', 'max:255'],
            'reviewed_on' => [...$needed, 'date', 'before_or_equal:today'],
            'next_review_on' => [...$needed, 'date', ...($enabling ? ['after_or_equal:today'] : [])],
            'policy_version' => [...$needed, 'string', 'max:50'],
            'minimum_age' => ['required', 'integer', 'min:18', 'max:99'],
            // Age and identity checks can be added to, never removed.
            'required_verifications' => ['required', 'array', function (string $attribute, mixed $value, \Closure $fail) {
                if (! is_array($value) || array_diff(['age', 'identity'], $value) !== []) {
                    $fail('Age and identity verification are always required.');
                }
            }],
            'required_verifications.*' => [Rule::in(JurisdictionRule::VERIFICATIONS)],
            'prohibited_categories' => ['nullable', 'string', 'max:5000'],
            'privacy_requirements' => ['nullable', 'string', 'max:5000'],
            'retention_days' => ['nullable', 'integer', 'min:1', 'max:36500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['legal_status.in' => 'A country can be enabled only when its legal status is approved.'];
    }
}
