<?php

namespace App\Domain\Profiles\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\User;
use App\Domain\Locations\Models\City;
use App\Domain\Profiles\Models\ContactPreference;
use App\Domain\Profiles\Models\GenderOption;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\Money;
use App\Domain\Profiles\ProfileStatus;
use App\Domain\Services\Models\Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class UpdateProfile
{
    public function __construct(private RecordAudit $audit, private TransitionProfile $transition) {}

    /**
     * @param  array<string, mixed>  $input  display_name, description, city_id, service_ids, rates and,
     *                                       from the owner only, contacts.
     */
    public function __invoke(Profile $profile, User $actor, array $input, int $expectedVersion): Profile
    {
        Gate::forUser($actor)->authorize('update', $profile);

        $data = Validator::make($input, [
            'display_name' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:4000'],
            'city_id' => ['nullable', 'uuid'],
            'gender_option_id' => ['nullable', 'uuid'],
            'service_ids' => ['array', 'max:30'],
            'service_ids.*' => ['uuid', 'distinct'],
            'rates' => ['array', 'max:10'],
            'rates.*.label' => ['nullable', 'string', 'max:40'],
            'rates.*.amount' => ['nullable', 'string', 'max:20'],
            'contacts' => ['array'],
            'contacts.*.value' => ['nullable', 'string', 'max:120'],
            'contacts.*.is_public' => ['boolean'],
        ])->validate();

        return DB::transaction(function () use ($profile, $actor, $data, $expectedVersion) {
            $locked = Profile::query()->with('country')->lockForUpdate()->findOrFail($profile->id);

            if ($locked->version !== $expectedVersion) {
                throw ValidationException::withMessages(['version' => 'Someone else saved this listing. Reload before editing; your last change was not saved.']);
            }

            // What was reported must still be there when a moderator looks.
            if ($locked->hidden_at) {
                throw ValidationException::withMessages(['status' => 'This listing cannot be changed while a safety check is open.']);
            }

            if (! $locked->status->isEditable()) {
                throw ValidationException::withMessages(['status' => 'This listing cannot be edited.']);
            }

            $cityId = $data['city_id'] ?? null;
            if ($cityId && ! City::where('country_id', $locked->country_id)->whereKey($cityId)->exists()) {
                throw ValidationException::withMessages(['city_id' => 'Choose a city in this country.']);
            }

            if (array_key_exists('gender_option_id', $data)) {
                $genderId = $data['gender_option_id'];
                if ($genderId && ! GenderOption::where('country_id', $locked->country_id)->where('enabled', true)->whereKey($genderId)->exists()) {
                    throw ValidationException::withMessages(['gender_option_id' => 'Choose one of the options for this country.']);
                }
                $locked->forceFill(['gender_option_id' => $genderId]);
            }

            $serviceIds = $data['service_ids'] ?? [];
            $usable = Service::where('country_id', $locked->country_id)->where('enabled', true)
                ->whereHas('category', fn ($category) => $category->where('enabled', true))
                ->whereIn('id', $serviceIds)->count();
            if ($usable !== count($serviceIds)) {
                throw ValidationException::withMessages(['service_ids' => 'Choose only services offered in this country.']);
            }

            $rates = $this->rates($data['rates'] ?? [], $locked->country->currency_code);

            $locked->fill(['display_name' => $data['display_name'], 'description' => $data['description'] ?? null]);
            $locked->version++;
            $locked->save();

            $locked->cities()->sync($cityId ? [$cityId => ['country_id' => $locked->country_id, 'is_primary' => true]] : []);
            $locked->services()->sync(array_fill_keys($serviceIds, ['country_id' => $locked->country_id]));
            $locked->rates()->delete();
            foreach ($rates as $rate) {
                $locked->rates()->create($rate);
            }

            // Contact details belong to the listed person; an agency cannot redirect their callers.
            if ($actor->id === $locked->owner_id && array_key_exists('contacts', $data)) {
                $this->saveContacts($locked, $data['contacts']);
            }

            ($this->audit)('listing.updated', $locked, actorId: $actor->id);

            // Reviewed content changed, so it leaves the public site until reviewed again.
            return $locked->status->editNeedsReview()
                ? ($this->transition)($locked, ProfileStatus::PendingReview, $actor)
                : $locked;
        });
    }

    /**
     * @param  array<int, array{label?: string|null, amount?: string|null}>  $rows
     * @return list<array{label: string, amount_minor: int, currency_code: string}>
     */
    private function rates(array $rows, string $currency): array
    {
        $rates = [];

        foreach ($rows as $index => $row) {
            $label = trim((string) ($row['label'] ?? ''));
            $amount = trim((string) ($row['amount'] ?? ''));

            if ($label === '' && $amount === '') {
                continue;
            }

            $minor = Money::toMinor($amount, $currency);

            if ($label === '' || $minor === null) {
                throw ValidationException::withMessages(["rates.{$index}.amount" => "Each rate needs a name and an amount in {$currency}."]);
            }

            $rates[] = ['label' => $label, 'amount_minor' => $minor, 'currency_code' => $currency];
        }

        return $rates;
    }

    /** @param array<string, array{value?: string|null, is_public?: bool}> $contacts */
    private function saveContacts(Profile $profile, array $contacts): void
    {
        foreach (array_keys(ContactPreference::METHODS) as $method) {
            $value = trim((string) ($contacts[$method]['value'] ?? ''));

            if ($value === '') {
                $profile->contacts()->where('method', $method)->delete();

                continue;
            }

            $valid = $method === 'email'
                ? filter_var($value, FILTER_VALIDATE_EMAIL) !== false
                : preg_match('/^\+?[0-9 ()-]{6,30}$/', $value) === 1;

            if (! $valid) {
                throw ValidationException::withMessages(["contacts.{$method}.value" => 'That does not look like a valid '.strtolower(ContactPreference::METHODS[$method]).' contact.']);
            }

            $contact = $profile->contacts()->where('method', $method)->first()
                ?? $profile->contacts()->make(['method' => $method]);
            $contact->fill(['value' => $value, 'is_public' => (bool) ($contacts[$method]['is_public'] ?? false)])->save();
        }
    }
}
