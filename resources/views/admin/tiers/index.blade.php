<x-layout title="Tiers">
    <p class="text-sm"><a href="{{ route('admin.dashboard') }}">Admin</a></p>
    <h1>Listing tiers</h1>
    <ul class="mt-6 space-y-2">
        @forelse ($countries as $country)
            <li class="card"><a href="{{ route('admin.tiers.show', $country) }}">{{ $country->name }}</a></li>
        @empty
            <li class="card text-muted">Add a country first.</li>
        @endforelse
    </ul>
</x-layout>
