<x-layout :title="$country->name">
    @php($rule = $country->rule)
    <p class="text-sm"><a href="{{ route('admin.countries.index') }}">Countries</a></p>
    <h1>{{ $country->name }} <span class="badge {{ $rule->enabled ? 'badge-on' : '' }}">{{ $rule->enabled ? 'Enabled' : 'Disabled' }}</span></h1>
    <p class="mt-1 text-sm text-muted">{{ $country->iso_code }} · {{ $country->currency_code }}</p>
    @can('places.manage')<p class="mt-2 text-sm"><a href="{{ route('admin.places.index', $country) }}">Regions and cities</a></p>@endcan
    @if ($rule->enabled && $rule->next_review_on->lt(today()))
        <p role="alert" class="mt-4 rounded-control border border-danger p-3 text-sm text-danger">The legal review is overdue, so this country is closed to the public.</p>
    @endif

    <section class="card mt-6" aria-labelledby="rules">
        <h2 id="rules">Jurisdiction rules</h2>
        <form method="POST" action="{{ route('admin.countries.update', $country) }}" class="mt-4 grid gap-4 sm:grid-cols-2">
            @csrf @method('PUT')
            <div>
                <label class="label" for="legal_status">Legal status</label>
                <select class="input" id="legal_status" name="legal_status">
                    @foreach (['pending', 'approved', 'rejected'] as $status)
                        <option value="{{ $status }}" @selected(old('legal_status', $rule->legal_status) === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <x-field name="approval_reference" label="Legal approval reference" :value="$rule->approval_reference" />
            <x-field name="reviewed_on" label="Reviewed on" type="date" :value="$rule->reviewed_on?->toDateString()" />
            <x-field name="next_review_on" label="Next review due" type="date" :value="$rule->next_review_on?->toDateString()" />
            <x-field name="policy_version" label="Legal policy version" :value="$rule->policy_version" />
            <x-field name="minimum_age" label="Minimum age" type="number" min="18" :value="$rule->minimum_age" required />
            <x-field name="retention_days" label="Data retention (days)" type="number" min="1" :value="$rule->retention_days" />
            <fieldset>
                <legend class="label">Required verifications</legend>
                @foreach (\App\Domain\Compliance\Models\JurisdictionRule::VERIFICATIONS as $check)
                    <label class="mr-4 inline-flex min-h-11 items-center gap-2 text-sm">
                        <input type="checkbox" name="required_verifications[]" value="{{ $check }}" class="size-4"
                            @checked(in_array($check, old('required_verifications', $rule->required_verifications)))> {{ ucfirst($check) }}
                    </label>
                @endforeach
                <p class="text-xs text-muted">Age and identity are always required.</p>
            </fieldset>
            @foreach (['prohibited_categories' => 'Prohibited categories and services', 'privacy_requirements' => 'Privacy requirements'] as $name => $label)
                <div>
                    <label class="label" for="{{ $name }}">{{ $label }}</label>
                    <textarea class="input py-2" rows="4" id="{{ $name }}" name="{{ $name }}">{{ old($name, $rule->$name) }}</textarea>
                </div>
            @endforeach
            <label class="flex min-h-11 items-center gap-2 text-sm font-medium sm:col-span-2">
                <input type="checkbox" name="enabled" value="1" class="size-4" @checked(old('enabled', $rule->enabled))>
                Open this country to the public (needs approved status and all review details)
            </label>
            <div class="sm:col-span-2"><button class="btn">Save rules</button></div>
        </form>
    </section>

    <section class="card mt-6" aria-labelledby="categories">
        <h2 id="categories">Categories in {{ $country->name }}</h2>
        <ul class="mt-3 divide-y divide-line">
            @forelse ($country->categories as $category)
                <li class="py-2">
                <div class="flex items-center justify-between gap-3">
                    <span>{{ $category->name }} <span class="badge {{ $category->enabled ? 'badge-on' : '' }}">{{ $category->enabled ? 'Enabled' : 'Disabled' }}</span></span>
                    <form method="POST" action="{{ route('admin.categories.toggle', [$country, $category]) }}">
                        @csrf @method('PATCH')
                        <button class="btn btn-quiet">{{ $category->enabled ? 'Disable' : 'Enable' }}<span class="sr-only"> {{ $category->name }}</span></button>
                    </form>
                </div>
                <ul class="mt-1 flex flex-wrap items-center gap-2 pl-3">
                    @foreach ($category->services as $service)
                        <li>
                            <form method="POST" action="{{ route('admin.services.toggle', [$country, $category, $service]) }}">
                                @csrf @method('PATCH')
                                <button class="badge {{ $service->enabled ? 'badge-on' : '' }} min-h-11 cursor-pointer" title="Turn on or off">{{ $service->name }}: {{ $service->enabled ? 'on' : 'off' }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route('admin.services.store', [$country, $category]) }}" class="mt-2 flex max-w-md gap-2 pl-3">
                    @csrf
                    <input class="input" name="service" aria-label="New service in {{ $category->name }}" placeholder="New service" required maxlength="100">
                    <button class="btn btn-quiet">Add</button>
                </form>
                </li>
            @empty
                <li class="py-2 text-muted">No categories yet.</li>
            @endforelse
        </ul>
        <form method="POST" action="{{ route('admin.categories.store', $country) }}" class="mt-4 flex max-w-md flex-wrap items-end gap-3">
            @csrf
            <div class="flex-1"><x-field name="name" label="New category" required maxlength="100" /></div>
            <button class="btn">Add category</button>
        </form>
    </section>

    <section class="card mt-6" aria-labelledby="genders">
        <h2 id="genders">Gender options</h2>
        <p class="mt-1 text-sm text-muted">Turn an option on only if listing under it is safe for people in {{ $country->name }}. In some countries it can lead to arrest or violence.</p>
        <ul class="mt-3 flex flex-wrap gap-2">
            @foreach ($country->genders as $gender)
                <li><form method="POST" action="{{ route('admin.genders.toggle', [$country, $gender]) }}">@csrf @method('PATCH')
                    <button class="badge {{ $gender->enabled ? 'badge-on' : '' }} min-h-11 cursor-pointer">{{ $gender->name }}: {{ $gender->enabled ? 'on' : 'off' }}</button></form></li>
            @endforeach
        </ul>
        <form method="POST" action="{{ route('admin.genders.store', $country) }}" class="mt-3 flex max-w-md gap-2">@csrf
            <input class="input" name="gender" aria-label="New gender option" placeholder="New option" required maxlength="40"><button class="btn btn-quiet">Add</button></form>
        <form method="POST" action="{{ route('admin.countries.dial-code', $country) }}" class="mt-6 flex max-w-xs items-end gap-2">@csrf @method('PUT')
            <div class="flex-1"><label class="label" for="dial_code">Telephone code (digits)</label><input class="input" id="dial_code" name="dial_code" value="{{ $country->dial_code }}" inputmode="numeric" maxlength="4"></div>
            <button class="btn btn-quiet">Save code</button></form>
    </section>
</x-layout>
