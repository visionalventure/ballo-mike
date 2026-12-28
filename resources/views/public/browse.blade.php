@php($place = $city ? $city->name.', '.$country->name : $country?->name)
<x-layout :title="$place ? 'Listings in '.$place : 'Browse'"
    :description="$place ? 'Reviewed listings in '.$place.'.' : 'Browse reviewed listings by country and city.'"
    :canonical="$city ? route('browse.city', [strtolower($country->iso_code), $city->slug]) : ($country ? route('browse.country', strtolower($country->iso_code)) : route('browse'))"
    :noindex="$category || $type">
    <nav aria-label="Breadcrumb" class="text-sm">
        <a href="{{ route('browse') }}">Browse</a>
        @if ($country) / <a href="{{ route('browse.country', strtolower($country->iso_code)) }}">{{ $country->name }}</a>@endif
        @if ($city) / <span aria-current="page">{{ $city->name }}</span>@endif
    </nav>
    <h1 class="mt-1">{{ $place ? 'Listings in '.$place : 'Browse listings' }}</h1>

    <form method="GET" action="{{ route('browse') }}" class="card mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <div><label class="label" for="country">Country</label>
            <select class="input" id="country" name="country">
                <option value="">All</option>
                @foreach ($countries as $c)<option value="{{ $c->iso_code }}" @selected($country?->id === $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        <div><label class="label" for="city">City</label>
            <select class="input" id="city" name="city">
                <option value="">All</option>
                @foreach ($cities as $c)<option value="{{ $c->slug }}" @selected($city?->id === $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        <div><label class="label" for="category">Category</label>
            <select class="input" id="category" name="category">
                <option value="">All</option>
                @foreach ($categories as $c)<option value="{{ $c->slug }}" @selected($category === $c->slug)>{{ $c->name }}</option>@endforeach
            </select></div>
        <div><label class="label" for="type">Type</label>
            <select class="input" id="type" name="type">
                <option value="">All</option>
                <option value="individual" @selected($type === 'individual')>Independent</option>
                <option value="agency" @selected($type === 'agency')>With an agency</option>
            </select></div>
        <div class="flex items-end"><button class="btn w-full">Apply</button></div>
        @unless ($country)<p class="text-xs text-muted sm:col-span-2 lg:col-span-5">Choose a country and apply to filter by city and category.</p>@endunless
    </form>

    @if ($listings->isEmpty())
        <div class="card mt-6 text-center">
            <h2>Nothing matches yet</h2>
            <p class="mt-2 text-muted">Try a wider area or remove a filter.</p>
        </div>
    @else
        <ul class="mt-6 grid gap-4 sm:grid-cols-2">@foreach ($listings as $listing)<x-listing-card :listing="$listing" />@endforeach</ul>
        <div class="mt-6">{{ $listings->links() }}</div>
    @endif
</x-layout>
