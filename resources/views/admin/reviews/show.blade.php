<x-layout :title="'Review '.$profile->display_name">
    <p class="text-sm"><a href="{{ route('admin.reviews.index') }}">Review queue</a></p>
    <h1 class="break-words">{{ $profile->display_name }} <span class="badge">{{ $profile->status->label() }}</span></h1>
    <p class="text-sm text-muted">{{ $profile->country->name }} · account {{ $profile->owner->email }}@if ($profile->agency) · agency {{ $profile->agency->name }}@endif</p>
    @if ($missing)<p class="mt-3 rounded-control border border-line bg-surface p-3 text-sm">Checks still missing: {{ implode(', ', $missing) }}. Approval does not publish without them.</p>@endif

    <section class="card mt-6">
        <h2>Submitted content</h2>
        <p class="mt-1 text-sm"><a href="{{ route('admin.photos.index') }}">Photos are reviewed separately</a></p>
        <p class="mt-2 whitespace-pre-line break-words">{{ $profile->description }}</p>
        <p class="mt-3 text-sm">Gender: {{ $profile->gender?->name ?? 'none' }} · Age: {{ $profile->owner->age() ?? 'not yet known' }}</p>
        <p class="text-sm">City: {{ $profile->cities->first()?->name ?? 'none' }}</p>
        <p class="text-sm">Services: {{ $profile->services->pluck('name')->join(', ') ?: 'none' }}</p>
        <p class="text-sm">Rates: {{ $profile->rates->map(fn ($r) => $r->label.' '.$r->formatted())->join(', ') ?: 'none' }}</p>
    </section>

    @if ($profile->owner_id === auth()->id())
        <p class="card mt-6">This is your own listing, so another moderator must decide.</p>
    @else
        <form method="POST" action="{{ route('admin.reviews.decide', $profile) }}" class="card mt-6 space-y-3">
            @csrf
            <input type="hidden" name="version" value="{{ $profile->version }}">
            <div><label class="label" for="reason">Reason (the owner reads this; needed to reject or suspend)</label><textarea class="input py-2" id="reason" name="reason" rows="3" maxlength="1000"></textarea></div>
            <div class="flex flex-wrap gap-3">
                @if ($profile->status->value === 'pending_review')
                    <button class="btn" name="to" value="approved">Approve</button>
                    <button class="btn btn-quiet" name="to" value="rejected">Reject or request changes</button>
                @endif
                @if ($profile->status->value === 'suspended')
                    <button class="btn" name="to" value="pending_review">Restore for review</button>
                @elseif ($profile->status->value !== 'archived')
                    <button class="btn btn-quiet" name="to" value="suspended">Suspend</button>
                @endif
            </div>
        </form>
    @endif

    <section class="card mt-6"><h2>History</h2>
        <ul class="mt-2 text-sm">@foreach ($profile->history as $entry)<li class="py-1">{{ $entry->created_at->toDateTimeString() }} UTC: {{ str_replace('_', ' ', $entry->to_status) }}@if ($entry->reason) — {{ $entry->reason }}@endif</li>@endforeach</ul>
    </section>
</x-layout>
