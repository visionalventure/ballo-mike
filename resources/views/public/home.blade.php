<x-layout description="A moderated directory of adults, organised by country.">
    <section class="max-w-2xl">
        <h1>A private, moderated directory</h1>
        <p class="mt-4 text-lg text-muted">Listings are organised by country, reviewed by a person before they appear, and each country opens only after legal review.</p>
    </section>

    @if ($countries->isNotEmpty())
        <form method="GET" action="{{ route('browse') }}" class="card mt-8 flex flex-wrap items-end gap-3">
            <div class="min-w-52 flex-1">
                <label class="label" for="country">Country</label>
                <select class="input" id="country" name="country">
                    @foreach ($countries as $country)<option value="{{ $country->iso_code }}">{{ $country->name }}</option>@endforeach
                </select>
            </div>
            <div class="min-w-52 flex-1">
                <label class="label" for="q">Search (optional)</label>
                <input class="input" id="q" name="q" type="search" maxlength="100" placeholder="Name, city or service">
            </div>
            <button class="btn">Browse listings</button>
        </form>
    @endif

    @if ($recent->isNotEmpty())
        <section class="mt-10" aria-labelledby="recent">
            <h2 id="recent">Recently published</h2>
            <ul class="mt-4 grid gap-4 sm:grid-cols-2">@foreach ($recent as $listing)<x-listing-card :listing="$listing" />@endforeach</ul>
        </section>
    @endif

    <section class="mt-10" aria-labelledby="places">
        <h2 id="places">Where we are available</h2>
        @forelse ($countries as $country)
            <div class="mt-4">
                <h3 class="text-lg"><a href="{{ route('browse.country', strtolower($country->iso_code)) }}">{{ $country->name }}</a></h3>
                <ul class="flex flex-wrap gap-x-2">
                    @foreach ($country->cities->take(12) as $city)
                        <li><a class="nav-link" href="{{ route('browse.city', [strtolower($country->iso_code), $city->slug]) }}">{{ $city->name }}</a></li>
                    @endforeach
                </ul>
            </div>
        @empty
            <p class="mt-3 text-muted">The directory is not open in any country yet.</p>
        @endforelse
    </section>

    <section class="card mt-10" aria-labelledby="trust">
        <h2 id="trust">Before anything is published</h2>
        <p class="mt-2 text-muted">The listed person manages their own listing, the checks required in their country must be complete, and a moderator reviews the text. <a href="{{ route('safety') }}">How we handle safety</a>.</p>
    </section>
</x-layout>
