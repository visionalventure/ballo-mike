<x-layout :title="'Edit '.$profile->display_name">
    @php
        $status = $profile->status->value;
        $mine = $profile->owner_id === auth()->id();
        $moves = array_keys(array_filter([
            'pending_review' => in_array($status, ['draft', 'rejected', 'expired']),
            'draft' => $status === 'pending_review' || ($status === 'archived' && $mine),
            'published' => $status === 'approved' && $mine,
            'approved' => $status === 'published',
            'archived' => $mine && in_array($status, ['draft', 'rejected', 'approved', 'published', 'expired']),
        ]));
        $labels = ['pending_review' => 'Send for review', 'draft' => $status === 'archived' ? 'Restore as draft' : 'Withdraw from review', 'published' => 'Publish', 'approved' => 'Pause', 'archived' => 'Archive'];
    @endphp
    <p class="text-sm"><a href="{{ $mine ? route('account.listings.index') : route('account.agency') }}">Back</a></p>
    <h1 class="break-words">{{ $profile->display_name }} <span class="badge {{ $status === 'published' ? 'badge-on' : '' }}">{{ $profile->status->label() }}</span></h1>
    <p class="text-sm text-muted">{{ $profile->country->name }} · <a href="{{ route('account.listings.preview', $profile) }}">Preview</a></p>

    @if ($profile->currentTier)
        <p class="mt-2 text-sm">Featured as <strong>{{ $profile->currentTier->tier->name }}</strong> until {{ $profile->currentTier->ends_at->toFormattedDateString() }}.</p>
    @endif

    @if ($mine)
        <form method="POST" action="{{ route('account.listings.online', $profile) }}" class="card mt-4 flex flex-wrap items-center justify-between gap-3">
            @csrf
            <input type="hidden" name="show" value="{{ $profile->show_online ? 0 : 1 }}">
            <p class="min-w-52 flex-1 text-sm">{{ $profile->show_online ? 'Visitors can see when you are online.' : 'Your online status is hidden.' }}
                <span class="block text-muted">“Online” means you used the site in the last {{ \App\Domain\Profiles\Presence::MINUTES }} minutes while signed in. No times are shown.</span></p>
            <button class="btn btn-quiet">{{ $profile->show_online ? 'Hide my online status' : 'Show when I’m online' }}</button>
        </form>
    @endif

    @if ($profile->hidden_at)
        <p role="alert" class="mt-4 rounded-control border border-danger p-3 text-sm text-danger">This listing is hidden from the public while our team checks a safety concern.</p>
    @endif

    @if ($profile->status_reason)
        <p role="alert" class="mt-4 rounded-control border border-danger p-3 text-sm text-danger">Moderator note: {{ $profile->status_reason }}</p>
    @endif
    @if ($missing && in_array($status, ['draft', 'pending_review', 'approved', 'published']))
        <p class="mt-4 rounded-control border border-line bg-surface p-3 text-sm">Before this can be published these checks are still needed: <strong>{{ implode(', ', $missing) }}</strong>. <a href="{{ route('account.verification') }}">Identity check</a></p>
    @endif

    <div class="mt-4 flex flex-wrap gap-3">
        @foreach ($moves as $to)
            <form method="POST" action="{{ route('account.listings.status', $profile) }}">
                @csrf
                <input type="hidden" name="to" value="{{ $to }}">
                <input type="hidden" name="version" value="{{ $profile->version }}">
                <button class="btn {{ in_array($to, ['pending_review', 'published']) ? '' : 'btn-quiet' }}">{{ $labels[$to] }}</button>
            </form>
        @endforeach
    </div>

    @if ($profile->agency)
        <div class="card mt-4 flex flex-wrap items-center justify-between gap-3">
            <p>Part of <strong>{{ $profile->agency->name }}</strong>. Its managers can edit this listing's text, services and rates.</p>
            @if ($mine)
                <form method="POST" action="{{ route('account.listings.leave-agency', $profile) }}">@csrf @method('DELETE') <button class="btn btn-quiet">Leave agency</button></form>
            @endif
        </div>
    @endif

    <section class="card mt-6">
        @if ($profile->status->isEditable())
            <livewire:account.listing-editor :profile="$profile" />
        @else
            <p>This listing cannot be edited while it is {{ strtolower($profile->status->label()) }}.</p>
        @endif
    </section>

    <x-photos :profile="$profile" :photos="$photos" />

    <section class="card mt-6" aria-labelledby="history">
        <h2 id="history">History</h2>
        <ul class="mt-2 text-sm">@foreach ($profile->history as $entry)<li class="py-1">{{ $entry->created_at->toDateTimeString() }} UTC: {{ str_replace('_', ' ', $entry->to_status) }}@if ($entry->reason) — {{ $entry->reason }}@endif</li>@endforeach</ul>
    </section>
</x-layout>
