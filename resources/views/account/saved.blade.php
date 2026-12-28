<x-layout title="Saved profiles">
    <h1>Saved profiles</h1>
    @if ($listings->isEmpty())
        <p class="card mt-6 text-muted">Nothing saved yet. <a href="{{ route('browse') }}">Browse listings</a></p>
    @else
        <ul class="listing-grid mt-6">@foreach ($listings as $listing)<x-listing-card :listing="$listing" />@endforeach</ul>
        <div class="mt-6">{{ $listings->links() }}</div>
    @endif
</x-layout>
