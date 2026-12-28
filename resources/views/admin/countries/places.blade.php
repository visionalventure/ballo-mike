<x-layout :title="'Places in '.$country->name">
    <p class="text-sm"><a href="{{ route('admin.countries.show', $country) }}">{{ $country->name }}</a></p>
    <h1>Regions and cities</h1>
    <form method="POST" action="{{ route('admin.places.region', $country) }}" class="card mt-6 flex max-w-md flex-wrap items-end gap-3">
        @csrf
        <div class="flex-1"><x-field name="name" label="New region" required maxlength="100" /></div>
        <button class="btn">Add region</button>
    </form>
    @forelse ($regions as $region)
        <section class="card mt-4">
            <h2>{{ $region->name }}</h2>
            <p class="mt-2 text-sm"><strong>Counties:</strong> {{ $region->counties->pluck('name')->join(', ') ?: 'none' }}</p>
            <p class="text-sm break-words"><strong>Cities:</strong> {{ $region->cities->pluck('name')->join(', ') ?: 'none' }}</p>
            <form method="POST" action="{{ route('admin.places.county', [$country, $region]) }}" class="mt-3 flex max-w-md gap-2">
                @csrf
                <input class="input" name="county" aria-label="New county in {{ $region->name }}" placeholder="New county (optional level)" required maxlength="100">
                <button class="btn btn-quiet">Add county</button>
            </form>
            <form method="POST" action="{{ route('admin.places.cities', [$country, $region]) }}" class="mt-3 max-w-md space-y-2">
                @csrf
                <label class="label" for="cities-{{ $region->id }}">Add cities, one per line</label>
                <textarea class="input py-2" rows="3" id="cities-{{ $region->id }}" name="cities" required></textarea>
                @if ($region->counties->isNotEmpty())
                    <select class="input" name="county_id" aria-label="County for these cities"><option value="">No county</option>@foreach ($region->counties as $county)<option value="{{ $county->id }}">{{ $county->name }}</option>@endforeach</select>
                @endif
                <button class="btn">Add cities</button>
            </form>
        </section>
    @empty
        <p class="card mt-4 text-muted">Add a region first, then its cities.</p>
    @endforelse
</x-layout>
