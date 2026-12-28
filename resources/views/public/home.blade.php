<x-layout wide description="A moderated directory of adults, organised by country.">
    @if (! $country)
        <section class="max-w-2xl">
            <h1>A private, moderated directory</h1>
            <p class="mt-4 text-lg text-muted">Listings are organised by country, reviewed by a person before they appear, and each country opens only after legal review.</p>
            <p class="mt-6 text-muted">The directory is not open in any country yet.</p>
        </section>
    @else
        <div class="grid gap-6 lg:grid-cols-[15rem_1fr]">
            <x-places :countries="$countries" :country="$country" :regions="$regions" />

            <div class="min-w-0">
                <h1>Listings in {{ $country->name }}</h1>
                <p class="mt-2 text-muted">Reviewed by a person before they appear.</p>

                <form method="GET" action="{{ route('browse') }}" role="search" class="mt-4 flex gap-2">
                    <input type="hidden" name="country" value="{{ $country->iso_code }}">
                    <label class="min-w-0 flex-1"><span class="sr-only">Search</span>
                        <input class="input" name="q" type="search" maxlength="100" placeholder="Name, city or service"></label>
                    <button class="btn">Search</button>
                </form>

                @php($filter = fn (array $extra = []) => route('browse', ['country' => $country->iso_code] + $extra))
                <nav aria-label="Quick filters" class="mt-3 flex flex-wrap gap-2">
                    <a class="chip" href="{{ $filter() }}">All</a>
                    <a class="chip" href="{{ $filter(['since' => 7]) }}">New this week</a>
                    @foreach ($genders as $gender)<a class="chip" href="{{ $filter(['gender' => $gender->slug]) }}">{{ $gender->name }}</a>@endforeach
                    <a class="chip" href="{{ $filter(['type' => 'individual']) }}">Independent</a>
                    <a class="chip" href="{{ $filter(['type' => 'agency']) }}">Agencies</a>
                </nav>

                @foreach ($featured as $name => $listings)
                    <section class="mt-8" aria-labelledby="tier-{{ $loop->index }}">
                        <h2 id="tier-{{ $loop->index }}" class="border-b border-line pb-3">{{ $name }}</h2>
                        <ul class="listing-grid mt-4">@foreach ($listings as $listing)<x-listing-card :listing="$listing" />@endforeach</ul>
                    </section>
                @endforeach
                @if ($featured)<p class="mt-3 text-xs text-muted">Featured listings are placed higher. This is not a check or an endorsement.</p>@endif

                <section class="mt-8" aria-labelledby="recent">
                    <div class="flex items-baseline justify-between gap-4 border-b border-line pb-3">
                        <h2 id="recent">Newly added</h2>
                        <a class="text-sm" href="{{ $filter() }}">See all {{ $total }}</a>
                    </div>
                    @if ($recent->isEmpty())
                        <p class="mt-4 text-muted">No listings here yet.</p>
                    @else
                        <ul class="listing-grid mt-4">@foreach ($recent as $listing)<x-listing-card :listing="$listing" />@endforeach</ul>
                    @endif
                </section>

                <section class="card mt-10" aria-labelledby="trust">
                    <h2 id="trust">Before anything is published</h2>
                    <p class="mt-2 text-muted">The checks required in {{ $country->name }} must be complete, and a moderator reviews the text and every photo. <a href="{{ route('safety') }}">How we handle safety</a>.</p>
                </section>
            </div>
        </div>
    @endif
</x-layout>
