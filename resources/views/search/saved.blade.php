<x-layout title="Saved searches" noindex>
    <h1>Saved searches</h1>
    <ul class="mt-6 space-y-3">
        @forelse ($searches as $saved)
            <li class="card flex flex-wrap items-center gap-3">
                <a class="min-w-40 flex-1" href="{{ route('browse', $saved->filters) }}">{{ $saved->name }}</a>
                <span class="badge {{ $saved->alerts ? 'badge-on' : '' }}">{{ $saved->alerts ? 'Email alerts on' : 'No alerts' }}</span>
                <form method="POST" action="{{ route('account.searches.update', $saved->id) }}">@csrf @method('PATCH') <button class="btn btn-quiet">{{ $saved->alerts ? 'Stop alerts' : 'Email me' }}<span class="sr-only"> for {{ $saved->name }}</span></button></form>
                <form method="POST" action="{{ route('account.searches.destroy', $saved->id) }}">@csrf @method('DELETE') <button class="btn btn-quiet">Delete<span class="sr-only"> {{ $saved->name }}</span></button></form>
            </li>
        @empty
            <li class="card text-muted">Nothing saved yet. <a href="{{ route('browse') }}">Search the directory</a>, then save the search.</li>
        @endforelse
    </ul>
</x-layout>
