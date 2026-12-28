@props(['listing'])
{{-- Needs cities, country, agency, photos, owner and contacts loaded. Contact values are never printed here. --}}
@php($photo = $listing->photos->first())
<li class="group relative flex flex-col overflow-hidden rounded-card border border-line bg-surface">
    <div class="relative aspect-[3/4] bg-raised">
        @if ($photo)
            <img src="{{ $photo->url('card') }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover object-top">
            @if ($listing->photos->count() > 1)<span class="pill right-2 top-2">{{ $listing->photos->count() }} photos</span>@endif
        @else
            <span aria-hidden="true" class="font-display absolute inset-0 flex items-center justify-center text-7xl text-accent-soft">{{ mb_strtoupper(mb_substr($listing->display_name, 0, 1)) }}</span>
        @endif
        <div class="absolute left-2 top-2 flex flex-col items-start gap-1">
            @if ($listing->currentTier)<span class="pill static border border-accent-soft">Featured · {{ $listing->currentTier->tier->name }}</span>@endif
            @if ($listing->isOnline())<span class="pill static flex items-center gap-1.5"><span aria-hidden="true" class="size-2 rounded-full bg-success"></span>Online</span>@endif
            @if ($listing->published_at?->gt(now()->subDays(7)))<span class="pill static">New</span>@endif
        </div>
        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-canvas via-canvas/80 to-transparent p-3 pt-12">
            <div class="flex items-end justify-between gap-2">
                <h3 class="min-w-0 text-base font-semibold break-words sm:text-lg"><a class="no-underline after:absolute after:inset-0 group-hover:underline" href="{{ route('listing', $listing->slug) }}">{{ $listing->display_name }}</a></h3>
                @if ($age = $listing->owner->age())<span class="badge shrink-0 text-ink">{{ $age }}<span class="sr-only"> years old</span></span>@endif
            </div>
            <p class="truncate text-sm text-muted">{{ $listing->cities->first()?->name }}, {{ $listing->country->name }}</p>
            <p class="truncate text-xs text-muted">{{ $listing->agency ? 'With '.$listing->agency->name : 'Independent' }}</p>
        </div>
    </div>
    <div class="relative z-[1] mt-auto p-2">
        @if ($listing->contacts->contains('is_public', true))
            <form method="POST" action="{{ route('listing.contact', $listing->slug) }}">
                @csrf
                <button class="btn btn-quiet w-full px-2">Show contact<span class="sr-only"> for {{ $listing->display_name }}</span></button>
            </form>
        @else
            <a class="btn btn-quiet w-full px-2 no-underline" href="{{ route('listing', $listing->slug) }}" tabindex="-1" aria-hidden="true">View profile</a>
        @endif
    </div>
</li>
