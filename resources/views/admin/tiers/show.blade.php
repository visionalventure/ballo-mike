<x-layout :title="'Tiers in '.$country->name">
    <p class="text-sm"><a href="{{ route('admin.tiers.index') }}">Tiers</a></p>
    <h1>Tiers in {{ $country->name }}</h1>
    <p class="mt-2 max-w-2xl text-sm text-muted">A tier only places a listing higher. It changes nothing about checks or moderation. No money may be taken for a tier until legal and payment provider approval are documented.</p>

    <section class="card mt-6" aria-labelledby="tiers">
        <h2 id="tiers">Tiers</h2>
        <ul class="mt-3 space-y-2">
            @forelse ($tiers as $tier)
                <li class="flex flex-wrap items-center gap-3">
                    <span class="min-w-40 flex-1">{{ $tier->name }} <span class="text-sm text-muted">order {{ $tier->rank }} · {{ $tier->max_active ? 'up to '.$tier->max_active : 'no limit' }}</span></span>
                    <span class="badge {{ $tier->enabled ? 'badge-on' : '' }}">{{ $tier->enabled ? 'On' : 'Off' }}</span>
                    <form method="POST" action="{{ route('admin.tiers.update', [$country, $tier]) }}">@csrf @method('PATCH')
                        <input type="hidden" name="enabled" value="{{ $tier->enabled ? 0 : 1 }}">
                        <button class="btn btn-quiet">{{ $tier->enabled ? 'Turn off' : 'Turn on' }}<span class="sr-only"> {{ $tier->name }}</span></button></form>
                </li>
            @empty
                <li class="text-muted">No tiers yet.</li>
            @endforelse
        </ul>
        <form method="POST" action="{{ route('admin.tiers.store', $country) }}" class="mt-5 grid gap-3 sm:grid-cols-4">
            @csrf
            <x-field name="name" label="Tier name" maxlength="30" required />
            <x-field name="rank" label="Order (higher is first)" type="number" min="1" max="100" required />
            <x-field name="max_active" label="Places (blank: no limit)" type="number" min="1" max="1000" />
            <div class="flex items-end"><button class="btn w-full">Add tier</button></div>
        </form>
    </section>

    <section class="card mt-6" aria-labelledby="featured">
        <h2 id="featured">Featured listings</h2>
        @if ($tiers->where('enabled', true)->isNotEmpty())
            <form method="POST" action="{{ route('admin.tiers.assign', $country) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                <x-field name="listing" label="Listing page address" required />
                <div><label class="label" for="tier_id">Tier</label>
                    <select class="input" id="tier_id" name="tier_id">
                        @foreach ($tiers->where('enabled', true) as $tier)<option value="{{ $tier->id }}">{{ $tier->name }}</option>@endforeach
                    </select></div>
                <x-field name="days" label="Days" type="number" min="1" max="365" value="30" required />
                <x-field name="reason" label="Why" maxlength="500" required />
                <div><button class="btn">Feature listing</button></div>
            </form>
        @else
            <p class="mt-3 text-muted">Turn a tier on before featuring anyone.</p>
        @endif
        <ul class="mt-5 space-y-2">
            @foreach ($assignments as $assignment)
                <li class="flex flex-wrap items-center gap-3">
                    <span class="min-w-40 flex-1">{{ $assignment->profile?->display_name ?? 'Deleted listing' }} <span class="text-sm text-muted">{{ $assignment->tier->name }} · until {{ $assignment->ends_at->toFormattedDateString() }} · {{ $assignment->reason }}</span></span>
                    <form method="POST" action="{{ route('admin.tiers.cancel', [$country, $assignment]) }}">@csrf @method('DELETE') <button class="btn btn-quiet">End now<span class="sr-only"> for {{ $assignment->profile?->display_name }}</span></button></form>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $assignments->links() }}</div>
    </section>
</x-layout>
