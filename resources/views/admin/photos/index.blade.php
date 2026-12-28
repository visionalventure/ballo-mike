<x-layout title="Photo review">
    <p class="text-sm"><a href="{{ route('admin.dashboard') }}">Admin</a></p>
    <h1>Photo review</h1>
    <p class="mt-3 max-w-2xl text-sm text-muted">Approve only photos of adults who appear willing, that show the listed person and break no content rule. If anyone could be under 18, or looks coerced or unaware, use “Serious concern”: the photo is locked away, the account is closed, and you should escalate at once.</p>
    @if ($stuck)<p role="alert" class="mt-4 rounded-control border border-danger p-3 text-sm text-danger">{{ $stuck }} upload(s) have waited over ten minutes to be processed. Check that the media worker and the scanner are running.</p>@endif
    <ul class="mt-6 grid gap-4 sm:grid-cols-2">
        @forelse ($photos as $photo)
            <li class="card">
                <img src="{{ $photo->url('card') }}" alt="Photo awaiting review for {{ $photo->profile->display_name }}" class="max-h-96 w-full rounded-control object-contain">
                <p class="mt-3"><a href="{{ route('admin.reviews.show', $photo->profile) }}">{{ $photo->profile->display_name }}</a>
                    <span class="text-sm text-muted">{{ $photo->profile->country->name }} · declared age {{ $photo->profile->owner->age() ?? 'unknown' }}</span></p>
                @if ($photo->duplicate_of)<p class="mt-2 text-sm text-danger">Looks like a photo on someone else's listing. It may be stolen.</p>@endif
                <form method="POST" action="{{ route('admin.photos.decide', $photo) }}" class="mt-3 space-y-3">
                    @csrf
                    <input class="input" name="reason" aria-label="Reason" placeholder="Reason (needed unless approving)" maxlength="1000">
                    <div class="flex flex-wrap gap-2">
                        <button class="btn" name="decision" value="approve">Approve</button>
                        <button class="btn btn-quiet" name="decision" value="reject">Reject</button>
                        <button class="btn btn-quiet" name="decision" value="hold">Serious concern</button>
                    </div>
                </form>
            </li>
        @empty
            <li class="card text-muted">No photos are waiting.</li>
        @endforelse
    </ul>
    <div class="mt-4">{{ $photos->links() }}</div>
</x-layout>
