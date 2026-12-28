<form wire:submit="save" class="space-y-5">
    {{-- "status" errors come from the publish and review buttons; the page shows those itself. --}}
    @php($problems = collect($errors->getMessages())->except('status')->flatten())
    @if ($problems->isNotEmpty())
        <div role="alert" class="rounded-control border border-danger p-3 text-sm text-danger">
            <p class="font-semibold">Not saved.</p>
            <ul>@foreach ($problems as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @if ($profile->status->editNeedsReview())
        <p class="rounded-control border border-line bg-canvas p-3 text-sm">Saving changes hides this listing until a moderator has reviewed them.</p>
    @endif

    <div>
        <label class="label" for="display_name">Display name</label>
        <input class="input" id="display_name" wire:model.live.blur="display_name" maxlength="60" required>
    </div>
    <div>
        <label class="label" for="gender_option_id">Gender</label>
        <select class="input" id="gender_option_id" wire:model.live="gender_option_id">
            <option value="">Choose</option>
            @foreach ($genders as $gender)<option value="{{ $gender->id }}">{{ $gender->name }}</option>@endforeach
        </select>
    </div>
    <div>
        <label class="label" for="description">Description</label>
        <textarea class="input py-2" id="description" rows="6" maxlength="4000" wire:model.live.blur="description"></textarea>
        <p class="mt-1 text-xs text-muted">Do not include your home address or other private details.</p>
    </div>
    <div>
        <label class="label" for="city_id">City</label>
        <select class="input" id="city_id" wire:model.live="city_id">
            <option value="">Choose a city</option>
            @foreach ($cities as $city)<option value="{{ $city->id }}">{{ $city->name }}</option>@endforeach
        </select>
    </div>

    <fieldset>
        <legend class="label">Services</legend>
        @forelse ($services as $category => $group)
            <p class="mt-2 text-sm text-muted">{{ $category }}</p>
            @foreach ($group as $service)
                <label wire:key="service-{{ $service->id }}" class="mr-4 inline-flex min-h-11 items-center gap-2 text-sm">
                    <input type="checkbox" class="size-4" value="{{ $service->id }}" wire:model.live="service_ids"> {{ $service->name }}
                </label>
            @endforeach
        @empty
            <p class="text-sm text-muted">No services have been set up for this country yet.</p>
        @endforelse
    </fieldset>

    <fieldset>
        <legend class="label">Rates in {{ $profile->country->currency_code }}</legend>
        @foreach ($rates as $i => $rate)
            <div wire:key="rate-{{ $i }}" class="mb-2 grid grid-cols-2 gap-2">
                <input class="input" aria-label="Rate {{ $i + 1 }} name" placeholder="Name, such as one hour" wire:model.live.blur="rates.{{ $i }}.label" maxlength="40">
                <input class="input" aria-label="Rate {{ $i + 1 }} amount" placeholder="Amount" inputmode="decimal" wire:model.live.blur="rates.{{ $i }}.amount">
            </div>
        @endforeach
        <button type="button" class="btn btn-quiet" wire:click="addRate">Add another rate</button>
    </fieldset>

    @if ($contacts !== [])
        <fieldset>
            <legend class="label">Contact details</legend>
            <p class="mb-2 text-xs text-muted">Only the ones you mark as shown can be seen by visitors, after they ask.</p>
            @foreach (\App\Domain\Profiles\Models\ContactPreference::METHODS as $method => $label)
                <div class="mb-2 flex flex-wrap items-center gap-3">
                    <input class="input max-w-xs" aria-label="{{ $label }}" placeholder="{{ $label }}" wire:model.live.blur="contacts.{{ $method }}.value">
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" class="size-4" wire:model.live="contacts.{{ $method }}.is_public"> Show {{ $label }}</label>
                </div>
            @endforeach
        </fieldset>
    @endif

    <div class="flex flex-wrap items-center gap-3">
        <button class="btn">Save</button>
        <p role="status" class="text-sm text-muted">
            <span wire:loading>Saving…</span>
            <span wire:loading.remove>{{ $savedAt ? 'Saved at '.$savedAt.' UTC' : '' }}</span>
        </p>
    </div>
</form>
