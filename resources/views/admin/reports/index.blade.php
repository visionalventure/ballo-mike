<x-layout title="Reports">
    <p class="text-sm"><a href="{{ route('admin.dashboard') }}">Admin</a></p>
    <h1>Reports</h1>
    <p class="mt-2 max-w-2xl text-sm text-muted">If anyone may be under 18 or forced, choose “Close account and keep evidence”, then escalate at once.</p>
    @if ($contacts->isNotEmpty())
        <ul class="mt-3 text-sm">
            @foreach (\App\Domain\Safety\Models\SafetyContact::ROLES as $role => $label)
                @if ($contact = $contacts->get($role))<li><strong>{{ $label }}:</strong> {{ $contact->name }} {{ $contact->phone }}</li>@endif
            @endforeach
        </ul>
    @else
        <p class="mt-3 text-sm text-danger">No safety lead is named yet. Ask an administrator to fill in “Team and safety”.</p>
    @endif
    <ul class="mt-6 space-y-4">
        @forelse ($queue as $entry)
            @php($group = $reports[$entry->profile_id])
            @php($listing = $group->first()->profile)
            <li class="card">
                <h2 class="break-words">{{ $listing->display_name }} <span class="text-sm font-normal text-muted">{{ $listing->country->name }}</span>
                    @if ($entry->urgent)<span class="badge border-danger text-danger">Serious</span>@endif
                    @if ($listing->hidden_at)<span class="badge">Hidden from the public</span>@endif</h2>
                <p class="text-sm"><a href="{{ route('admin.reviews.show', $listing) }}">Open listing</a></p>
                @if ($local = $safety->get($listing->country_id))
                    <p class="mt-1 text-sm text-muted">@foreach (\App\Domain\Safety\Models\CountrySafety::FIELDS as $field => $label)@if ($local->{$field}){{ $label }}: {{ $local->{$field} }}. @endif @endforeach</p>
                @endif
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
