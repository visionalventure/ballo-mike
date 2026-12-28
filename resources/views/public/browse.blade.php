@php($country = $criteria->country)
@php($city = $criteria->city)
@php($place = $city ? $city->name.', '.$country->name : $country?->name)
@php($filtered = collect($criteria->toArray())->except(['country', 'city'])->isNotEmpty())
<x-layout wide :title="$place ? 'Listings in '.$place : 'Browse'"
    :description="$place ? 'Reviewed listings in '.$place.'.' : 'Browse reviewed listings by country and city.'"
    :canonical="$city ? route('browse.city', [strtolower($country->iso_code), $city->slug]) : ($country ? route('browse.country', strtolower($country->iso_code)) : route('browse'))"
    :noindex="$filtered">
    <div class="{{ $country ? 'grid gap-6 lg:grid-cols-[15rem_1fr]' : '' }}">
    @if ($country)<x-places :countries="$countries" :country="$country" :regions="$places" :city="$city" />@endif
    <div class="min-w-0">
    <nav aria-label="Breadcrumb" class="text-sm">
        <a href="{{ route('browse') }}">Browse</a>
        @if ($country) / <a href="{{ route('browse.country', strtolower($country->iso_code)) }}">{{ $country->name }}</a>@endif
        @if ($city) / <span aria-current="page">{{ $city->name }}</span>@endif
    </nav>
    <h1 class="mt-1">{{ $place ? 'Listings in '.$place : 'Browse listings' }}</h1>

    <form method="GET" action="{{ route('browse') }}" class="card mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="sm:col-span-2 lg:col-span-4"><label class="label" for="q">Search</label>
            <input class="input" id="q" name="q" type="search" value="{{ $criteria->text }}" maxlength="100" autocomplete="off"
                list="suggestions" data-suggest="{{ route('search.suggest') }}" placeholder="Name, city or service">
            <datalist id="suggestions"></datalist></div>
        <div><label class="label" for="country">Country</label>
            <select class="input" id="country" name="country">
                <option value="">All</option>
                @foreach ($countries as $c)<option value="{{ $c->iso_code }}" @selected($country?->id === $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        @if ($country)
            <div><label class="label" for="region">Region</label>
                <select class="input" id="region" name="region">
                    <option value="">All</option>
                    @foreach ($regions as $r)<option value="{{ $r->slug }}" @selected($criteria->region?->id === $r->id)>{{ $r->name }}</option>@endforeach
                </select></div>
            <div><label class="label" for="city">City</label>
                <select class="input" id="city" name="city">
                    <option value="">All</option>
                    @foreach ($cities as $c)<option value="{{ $c->slug }}" @selected($city?->id === $c->id)>{{ $c->name }}</option>@endforeach
                </select></div>
            <div><label class="label" for="category">Category</label>
                <select class="input" id="category" name="category">
                    <option value="">All</option>
                    @foreach ($categories as $c)<option value="{{ $c->slug }}" @selected($criteria->category === $c->slug)>{{ $c->name }}</option>@endforeach
                </select></div>
            <div><label class="label" for="gender">Gender</label>
                <select class="input" id="gender" name="gender">
                    <option value="">All</option>
                    @foreach ($genders as $g)<option value="{{ $g->slug }}" @selected($criteria->gender === $g->slug)>{{ $g->name }}</option>@endforeach
                </select></div>
            <div><label class="label" for="price_min">Price from ({{ $country->currency_code }})</label>
                <input class="input" id="price_min" name="price_min" inputmode="decimal" value="{{ $criteria->toArray()['price_min'] ?? '' }}"></div>
            <div><label class="label" for="price_max">Price to ({{ $country->currency_code }})</label>
                <input class="input" id="price_max" name="price_max" inputmode="decimal" value="{{ $criteria->toArray()['price_max'] ?? '' }}"></div>
        @endif
        <div><label class="label" for="type">Type</label>
            <select class="input" id="type" name="type">
                <option value="">All</option>
                <option value="individual" @selected($criteria->type === 'individual')>Independent</option>
                <option value="agency" @selected($criteria->type === 'agency')>With an agency</option>
            </select></div>
        <div><label class="label" for="since">Published</label>
            <select class="input" id="since" name="since">
                <option value="">Any time</option>
                <option value="7" @selected($criteria->since === 7)>Last 7 days</option>
                <option value="30" @selected($criteria->since === 30)>Last 30 days</option>
            </select></div>
        @if ($country)
            <div><label class="label" for="sort">Sort by</label>
                <select class="input" id="sort" name="sort">
                    <option value="newest">{{ $criteria->text !== '' ? 'Best match' : 'Newest' }}</option>
                    <option value="price_low" @selected($criteria->sort === 'price_low')>Lowest price</option>
                    <option value="price_high" @selected($criteria->sort === 'price_high')>Highest price</option>
                </select></div>
        @endif
        <label class="flex min-h-11 items-center gap-2 self-end text-sm"><input type="checkbox" name="online" value="1" class="size-4" @checked($criteria->online)> Online now</label>
        <div class="flex items-end"><button class="btn w-full">Search</button></div>
        @unless ($country)<p class="text-xs text-muted sm:col-span-2 lg:col-span-4">Choose a country and search to filter by place, category and price.</p>@endunless
    </form>

    @if ($degraded)<p role="status" class="mt-4 text-sm text-muted">Smart search is unavailable, so only exact words are matched.</p>@endif

    @auth
        @if (auth()->user()->hasVerifiedEmail() && $criteria->toArray())
            <form method="POST" action="{{ route('account.searches.store') }}" class="card mt-4 flex flex-wrap items-end gap-3">
                @csrf
                @foreach ($criteria->toArray() as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
                <div class="min-w-52 flex-1"><x-field name="name" label="Save this search as" maxlength="80" required /></div>
                <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="alerts" value="1" class="size-4"> Email me new results</label>
                <button class="btn btn-quiet">Save search</button>
            </form>
        @endif
    @endauth

    <p class="mt-6 text-sm text-muted" role="status">{{ $listings->total() }} {{ Str::plural('result', $listings->total()) }}</p>
    @if ($listings->isEmpty())
        <div class="card mt-2 text-center">
            <h2>Nothing matches yet</h2>
            <p class="mt-2 text-muted">Try a wider area or remove a filter.</p>
        </div>
    @else
        @if ($listings->contains(fn ($listing) => $listing->currentTier !== null))<p class="mt-1 text-xs text-muted">Featured listings are placed higher. This is not a check or an endorsement.</p>@endif
        <ul class="listing-grid mt-2">@foreach ($listings as $listing)<x-listing-card :listing="$listing" />@endforeach</ul>
        <div class="mt-6">{{ $listings->links() }}</div>
    @endif
    </div>
    </div>
</x-layout>
