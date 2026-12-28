<x-layout title="Review queue">
    <p class="text-sm"><a href="{{ route('admin.dashboard') }}">Admin</a></p>
    <h1>Review queue</h1>
    <nav aria-label="Status" class="mt-3 flex flex-wrap gap-x-2">
        @foreach (['pending_review', 'published', 'approved', 'rejected', 'suspended'] as $s)
            <a class="nav-link {{ $status->value === $s ? 'font-semibold text-ink' : '' }}" href="{{ route('admin.reviews.index', ['status' => $s]) }}">{{ ucfirst(str_replace('_', ' ', $s)) }}</a>
        @endforeach
    </nav>
    <ul class="card mt-4 divide-y divide-line">
        @forelse ($listings as $listing)
            <li class="flex flex-wrap justify-between gap-3 py-3"><a href="{{ route('admin.reviews.show', $listing) }}">{{ $listing->display_name }}</a>
                <span class="text-sm text-muted">{{ $listing->country->name }} · waiting since {{ $listing->updated_at->diffForHumans() }}</span></li>
        @empty
            <li class="py-3 text-muted">No listings here.</li>
        @endforelse
    </ul>
    <div class="mt-4">{{ $listings->links() }}</div>

    <h2 class="mt-8">Agencies waiting or suspended</h2>
    @forelse ($agencies as $agency)
        <section class="card mt-4">
            <h3 class="text-lg">{{ $agency->name }} <span class="badge">{{ ucfirst(str_replace('_', ' ', $agency->status)) }}</span></h3>
            <p class="text-sm text-muted">{{ $agency->country->name }}</p>
            <p class="mt-2 whitespace-pre-line">{{ $agency->description }}</p>
            <form method="POST" action="{{ route('admin.agencies.decide', $agency) }}" class="mt-3 flex flex-wrap items-end gap-3">
                @csrf
                <input type="hidden" name="version" value="{{ $agency->version }}">
                <div class="min-w-52 flex-1"><label class="label" for="r-{{ $agency->id }}">Reason (needed to reject or suspend)</label><input class="input" id="r-{{ $agency->id }}" name="reason" maxlength="1000"></div>
                <button class="btn" name="to" value="approved">Approve</button>
                <button class="btn btn-quiet" name="to" value="rejected">Reject</button>
                <button class="btn btn-quiet" name="to" value="suspended">Suspend</button>
            </form>
        </section>
    @empty
        <p class="card mt-4 text-muted">No agencies are waiting.</p>
    @endforelse
</x-layout>
