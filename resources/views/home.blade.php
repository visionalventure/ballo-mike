<x-layout>
    <section class="max-w-2xl">
        <h1>A private, moderated directory</h1>
        <p class="mt-4 text-lg text-muted">Listings are organised by country, and each country opens only after legal review.</p>
    </section>

    <section class="card mt-10" aria-labelledby="countries">
        <h2 id="countries">Where we are available</h2>
        @forelse ($countries as $country)
            @if ($loop->first)<ul class="mt-4 flex flex-wrap gap-2">@endif
                <li class="badge badge-on">{{ $country->name }}</li>
            @if ($loop->last)</ul>@endif
        @empty
            <p class="mt-3 text-muted">The directory is not open in any country yet.</p>
        @endforelse
    </section>
</x-layout>
