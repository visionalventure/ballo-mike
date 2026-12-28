<x-layout title="Identity checks">
    <p class="text-sm"><a href="{{ route('admin.dashboard') }}">Admin</a></p>
    <h1>Identity checks</h1>
    <ul class="card mt-6 divide-y divide-line">
        @forelse ($requests as $check)
            <li class="flex flex-wrap justify-between gap-3 py-3"><a href="{{ route('admin.verifications.show', $check) }}">{{ $check->user->name }}</a>
                <span class="text-sm text-muted">waiting since {{ $check->created_at->diffForHumans() }}</span></li>
        @empty
            <li class="py-3 text-muted">Nothing is waiting.</li>
        @endforelse
    </ul>
    <div class="mt-4">{{ $requests->links() }}</div>
</x-layout>
