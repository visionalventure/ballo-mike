<?php

namespace App\Livewire\Account;

use App\Domain\Identity\Models\User;
use App\Domain\Locations\Models\City;
use App\Domain\Profiles\Actions\UpdateProfile;
use App\Domain\Profiles\Models\ContactPreference;
use App\Domain\Profiles\Models\GenderOption;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\Money;
use App\Domain\Profiles\ProfileStatus;
use App\Domain\Services\Models\Service;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ListingEditor extends Component
{
    #[Locked]
    public string $profileId;

    public int $version;

    public string $display_name = '';

    public string $description = '';

    public string $city_id = '';

    public string $gender_option_id = '';

    /** @var array<int, string> Browser input, so not necessarily a list. */
    public array $service_ids = [];

    /** @var list<array{label: string, amount: string}> */
    public array $rates = [];

    /** @var array<string, array{value: string, is_public: bool}> */
    public array $contacts = [];

    public string $savedAt = '';

    public function mount(Profile $profile): void
    {
        Gate::authorize('update', $profile);
        $profile->load(['cities', 'services', 'rates', 'contacts']);

        $this->profileId = $profile->id;
        $this->version = $profile->version;
        $this->display_name = $profile->display_name;
        $this->description = (string) $profile->description;
        $this->gender_option_id = (string) $profile->gender_option_id;
        $this->city_id = (string) $profile->cities->first()?->id;
        $this->service_ids = $profile->services->pluck('id')->values()->all();
        $this->rates = $profile->rates->map(fn ($rate) => [
            'label' => $rate->label,
            'amount' => str_replace(',', '', Money::toDecimal($rate->amount_minor, $rate->currency_code)),
        ])->values()->all();
        $this->rates[] = ['label' => '', 'amount' => ''];

        if ($profile->owner_id === auth()->id()) {
            foreach (array_keys(ContactPreference::METHODS) as $method) {
                $contact = $profile->contacts->firstWhere('method', $method);
                $this->contacts[$method] = ['value' => (string) $contact?->value, 'is_public' => (bool) $contact?->is_public];
            }
        }
    }

    /** Drafts save as you type. Reviewed listings need an explicit save, because saving hides them. */
    public function updated(): void
    {
        if (in_array($this->profile()->status, [ProfileStatus::Draft, ProfileStatus::Rejected], true)) {
            $this->save();
        }
    }

    public function addRate(): void
    {
        if (count($this->rates) < 10) {
            $this->rates[] = ['label' => '', 'amount' => ''];
        }
    }

    public function save(): void
    {
        $this->resetErrorBag();
        $profile = $this->profile();
        $wasReviewed = $profile->status->editNeedsReview();

        /** @var User $actor */
        $actor = auth()->user();
        $input = [
            'display_name' => $this->display_name,
            'description' => $this->description,
            'city_id' => $this->city_id ?: null,
            'gender_option_id' => $this->gender_option_id ?: null,
            'service_ids' => array_values($this->service_ids),
            'rates' => $this->rates,
        ];
        if ($this->contacts !== []) {
            $input['contacts'] = $this->contacts;
        }

        $saved = app(UpdateProfile::class)($profile, $actor, $input, $this->version);

        $this->version = $saved->version;
        $this->savedAt = now()->format('H:i:s');

        if ($wasReviewed) {
            session()->flash('status', 'Saved. Your listing is hidden until the changes are reviewed.');
            $this->redirectRoute('account.listings.edit', $saved);
        }
    }

    private function profile(): Profile
    {
        $profile = Profile::with('country')->findOrFail($this->profileId);
        Gate::authorize('update', $profile);

        return $profile;
    }

    public function render(): View
    {
        $profile = $this->profile();

        return view('livewire.account.listing-editor', [
            'profile' => $profile,
            'genders' => GenderOption::where('country_id', $profile->country_id)->where('enabled', true)->orderBy('position')->get(),
            'cities' => City::where('country_id', $profile->country_id)->orderBy('name')->get(),
            'services' => Service::with('category')->where('country_id', $profile->country_id)->where('enabled', true)
                ->whereHas('category', fn ($category) => $category->where('enabled', true))->orderBy('name')->get()
                ->groupBy(fn (Service $service) => $service->category->name),
        ]);
    }
}
