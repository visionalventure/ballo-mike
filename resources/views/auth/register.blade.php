@php($profile = $type === \App\Domain\Identity\AccountType::Profile)
<x-layout title="Create account">
    <div class="mx-auto max-w-xl">
        <p class="text-sm"><a href="{{ route('register') }}">All account types</a></p>
        <h1>{{ $profile ? 'Create your profile' : ($type->value === 'agency' ? 'Agency account' : 'Browsing account') }}</h1>
        @if ($type->value !== 'browse')
            <ol class="mt-3 flex flex-wrap gap-x-4 text-sm text-muted" aria-label="Steps">
                <li aria-current="step" class="font-semibold text-ink">1. Your details</li><li>2. Identity check</li><li>3. {{ $profile ? 'Review and publish' : 'Register your agency' }}</li>
            </ol>
        @endif

        @if ($countries->isEmpty())
            <p class="card mt-6">Accounts cannot be created yet: the directory is not open in any country.</p>
        @else
        <form method="POST" action="{{ route('register.store', $type->value) }}{{ $full ? '?setup=full' : '' }}" class="card mt-6 space-y-5">
            @csrf
            @if ($errors->any())
                <div role="alert" class="rounded-control border border-danger p-3 text-sm text-danger"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif

            @if ($profile)
                <div><x-field name="display_name" label="Display name" required maxlength="60" /><p class="mt-1 text-xs text-muted">Shown publicly on your profile.</p></div>
            @else
                <x-field name="name" label="Your name" autocomplete="name" required maxlength="100" />
            @endif

            <div>
                <label class="label" for="country_id">Country you are from</label>
                <select class="input" id="country_id" name="country_id" required>
                    <option value="">Choose a country</option>
                    @foreach ($countries as $country)<option value="{{ $country->id }}" data-dial="{{ $country->dial_code }}" @selected(old('country_id', $countries->count() === 1 ? $country->id : null) === $country->id)>{{ $country->name }}</option>@endforeach
                </select>
            </div>

            @if ($profile)
                <fieldset>
                    <legend class="label">Gender</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($countries as $country)
                            @foreach ($country->genders as $gender)
                                <label data-country="{{ $country->id }}" class="inline-flex min-h-11 items-center gap-2 rounded-control border border-line px-3 text-sm">
                                    <input type="radio" name="gender_option_id" value="{{ $gender->id }}" class="size-4" required @checked(old('gender_option_id') === $gender->id)>
                                    {{ $gender->name }}@if ($countries->count() > 1)<span class="no-js-only text-muted">({{ $country->name }})</span>@endif
                                </label>
                            @endforeach
                        @endforeach
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="label">Date of birth</legend>
                    <p class="mb-2 text-xs text-muted">Only your age is shown. It is checked against your ID.</p>
                    <div class="grid grid-cols-3 gap-2">
                        <select class="input" name="dob_day" aria-label="Day" required><option value="">Day</option>@foreach (range(1, 31) as $d)<option @selected((int) old('dob_day') === $d)>{{ $d }}</option>@endforeach</select>
                        <select class="input" name="dob_month" aria-label="Month" required><option value="">Month</option>@foreach (range(1, 12) as $m)<option value="{{ $m }}" @selected((int) old('dob_month') === $m)>{{ \Illuminate\Support\Carbon::create(2000, $m, 1)->format('F') }}</option>@endforeach</select>
                        <select class="input" name="dob_year" aria-label="Year" required><option value="">Year</option>@foreach (range(now()->year - 18, now()->year - 100) as $y)<option @selected((int) old('dob_year') === $y)>{{ $y }}</option>@endforeach</select>
                    </div>
                </fieldset>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="region_id">Region</label>
                        <select class="input" id="region_id" name="region_id">
                            <option value="">Any region</option>
                            @foreach ($countries as $country)@foreach ($country->regions as $region)<option value="{{ $region->id }}" data-country="{{ $country->id }}" @selected(old('region_id') === $region->id)>{{ $region->name }}</option>@endforeach @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="city_id">City</label>
                        <select class="input" id="city_id" name="city_id" required>
                            <option value="">Choose a city</option>
                            @foreach ($countries as $country)@foreach ($country->cities as $city)<option value="{{ $city->id }}" data-country="{{ $country->id }}" data-region="{{ $city->region_id }}" @selected(old('city_id') === $city->id)>{{ $city->name }}</option>@endforeach @endforeach
                        </select>
                    </div>
                </div>
            @endif

            <div>
                <label class="label" for="whatsapp_number">WhatsApp number</label>
                <div class="flex gap-2">
                    <select class="input max-w-36" id="dial_code" name="dial_code" aria-label="Country code">
                        <option value="">Code</option>
                        @foreach ($countries->whereNotNull('dial_code') as $country)<option value="{{ $country->dial_code }}" @selected(old('dial_code', $countries->count() === 1 ? $country->dial_code : null) === $country->dial_code)>+{{ $country->dial_code }} {{ $country->iso_code }}</option>@endforeach
                    </select>
                    <input class="input" type="tel" id="whatsapp_number" name="whatsapp_number" value="{{ old('whatsapp_number') }}" autocomplete="tel-national" required>
                </div>
                <p class="mt-1 text-xs text-muted">{{ $profile ? 'Visitors use this number to contact you, after they ask to see it.' : 'So that we can reach you. It is not shown to anyone.' }} For another country, start with + and the code.</p>
                @if ($profile)
                    <label class="mt-2 flex min-h-11 items-center gap-2 text-sm"><input type="hidden" name="calls" value="0"><input type="checkbox" name="calls" value="1" class="size-4" @checked(old('calls', '1'))> Use this number for calls too</label>
                @endif
            </div>

            @if ($full)
                <div>
                    <label class="label" for="description">About you</label>
                    <textarea class="input py-2" id="description" name="description" rows="5" maxlength="4000">{{ old('description') }}</textarea>
                    <p class="mt-1 text-xs text-muted">Do not include your home address.</p>
                </div>
                <fieldset>
                    <legend class="label">Services</legend>
                    @forelse ($services as $service)
                        <label data-country="{{ $service->country_id }}" class="mr-4 inline-flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="service_ids[]" value="{{ $service->id }}" class="size-4" @checked(in_array($service->id, old('service_ids', []), true))> {{ $service->name }}</label>
                    @empty
                        <p class="text-sm text-muted">No services have been set up yet.</p>
                    @endforelse
                </fieldset>
                <fieldset>
                    <legend class="label">Rates, in your country's currency</legend>
                    @foreach (range(0, 2) as $i)
                        <div class="mb-2 grid grid-cols-2 gap-2">
                            <input class="input" name="rates[{{ $i }}][label]" value="{{ old("rates.$i.label") }}" aria-label="Rate {{ $i + 1 }} name" placeholder="Name, such as one hour" maxlength="40">
                            <input class="input" name="rates[{{ $i }}][amount]" value="{{ old("rates.$i.amount") }}" aria-label="Rate {{ $i + 1 }} amount" placeholder="Amount" inputmode="decimal">
                        </div>
                    @endforeach
                </fieldset>
            @endif

            <x-field name="email" label="Email" type="email" autocomplete="username" required />
            <div>
                <label class="label" for="password">Password (8 characters or more)</label>
                <div class="flex gap-2">
                    <input class="input" type="password" id="password" name="password" autocomplete="new-password" required minlength="8">
                    <button type="button" class="btn btn-quiet js-only" data-show="password" aria-pressed="false">Show</button>
                </div>
            </div>
            <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="adult" value="1" class="size-4" required @checked(old('adult'))> I am 18 or older</label>
            @if ($documents->isNotEmpty())
                <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="terms" value="1" class="size-4" required>
                    <span>I accept the @foreach ($documents as $document)<a href="{{ route('page', $document->slug) }}" target="_blank" rel="noopener">{{ strtolower($document->title) }}</a>{{ $loop->last ? '' : ' and ' }}@endforeach</span></label>
            @endif
            <button class="btn w-full">{{ $type->value === 'browse' ? 'Create account' : 'Continue to identity check' }}</button>
        </form>
        @endif
    </div>
</x-layout>
