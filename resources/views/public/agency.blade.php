<x-layout :title="$agency->name" :description="\Illuminate\Support\Str::limit($agency->description ?? '', 150)" :canonical="route('agency', $agency->slug)">
    <p class="text-sm text-muted">Agency in <a href="{{ route('browse.country', strtolower($agency->country->iso_code)) }}">{{ $agency->country->name }}</a></p>
    <h1 class="mt-1 break-words">{{ $agency->name }}</h1>
    <p class="mt-3 max-w-2xl whitespace-pre-line">{{ $agency->description }}</p>
    <h2 class="mt-8">Listings</h2>
    @if ($listings->isEmpty())
        <p class="card mt-4 text-muted">This agency has no published listings.</p>
    @else
        <ul class="mt-4 grid gap-4 sm:grid-cols-2">@foreach ($listings as $listing)<x-listing-card :listing="$listing" />@endforeach</ul>
        <div class="mt-6">{{ $listings->links() }}</div>
    @endif
</x-layout>
