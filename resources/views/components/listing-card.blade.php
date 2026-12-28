@props(['listing'])
<li class="card flex gap-4">
    <span aria-hidden="true" class="font-display flex size-14 shrink-0 items-center justify-center rounded-full bg-raised text-2xl text-accent-soft">{{ mb_strtoupper(mb_substr($listing->display_name, 0, 1)) }}</span>
    <div class="min-w-0">
        <h3 class="font-display text-xl break-words"><a href="{{ route('listing', $listing->slug) }}">{{ $listing->display_name }}</a></h3>
        <p class="text-sm text-muted">{{ $listing->cities->first()?->name }}, {{ $listing->country->name }}</p>
        <p class="mt-1 text-sm text-muted">{{ $listing->agency ? 'With '.$listing->agency->name : 'Independent' }}</p>
    </div>
</li>
