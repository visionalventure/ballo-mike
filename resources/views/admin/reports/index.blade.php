<x-layout title="Reports">
    <p class="text-sm"><a href="{{ route('admin.dashboard') }}">Admin</a></p>
    <h1>Reports</h1>
    <p class="mt-2 max-w-2xl text-sm text-muted">If anyone may be under 18 or forced, choose “Close account and keep evidence”, then escalate at once.</p>
    <ul class="mt-6 space-y-4">
        @forelse ($queue as $entry)
            @php($group = $reports[$entry->profile_id])
            @php($listing = $group->first()->profile)
            <li class="card">
                <h2 class="break-words">{{ $listing->display_name }} <span class="text-sm font-normal text-muted">{{ $listing->country->name }}</span>
                    @if ($entry->urgent)<span class="badge border-danger text-danger">Serious</span>@endif
                    @if ($listing->hidden_at)<span class="badge">Hidden from the public</span>@endif</h2>
                <p class="text-sm"><a href="{{ route('admin.reviews.show', $listing) }}">Open listing</a></p>
                <ul class="mt-2 space-y-2 text-sm">
                    @foreach ($group as $report)
                        <li><strong>{{ \App\Domain\Safety\Models\Report::REASONS[$report->reason] }}</strong>
                            <span class="text-muted">{{ $report->created_at->diffForHumans() }}@if ($report->reporter_email) · {{ $report->reporter_email }}@endif</span>
                            @if ($report->details)<span class="block whitespace-pre-line break-words">{{ $report->details }}</span>@endif</li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route('admin.reports.decide', $listing->id) }}" class="mt-3 space-y-3">
                    @csrf
                    <input class="input" name="reason" aria-label="Reason" placeholder="Reason the owner can read (needed unless nothing is wrong)" maxlength="1000">
                    <div class="flex flex-wrap gap-2">
                        <button class="btn btn-quiet" name="outcome" value="dismissed">Nothing wrong</button>
                        <button class="btn" name="outcome" value="removed">Take listing down</button>
                        <button class="btn btn-quiet" name="outcome" value="account_closed">Close account and keep evidence</button>
                    </div>
                </form>
            </li>
        @empty
            <li class="card text-muted">No reports are waiting.</li>
        @endforelse
    </ul>
    <div class="mt-4">{{ $queue->links() }}</div>
</x-layout>
