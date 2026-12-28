@props(['listing'])
<li class="card flex gap-4">
    @if ($photo = $listing->photos->first())
        <img src="{{ $photo->url('thumb') }}" alt="" loading="lazy" width="96" height="96" class="size-24 shrink-0 rounded-control object-cover">
    @else
        <span aria-hidden="true" class="font-display flex size-24 shrink-0 items-center justify-center rounded-control bg-raised text-3xl text-accent-soft">{{ mb_strtoupper(mb_substr($listing->display_name, 0, 1)) }}</span>
    @endif
    <div class="min-w-0">
        <h3 class="font-display text-xl break-words"><a href="{{ route('listing', $listing->slug) }}">{{ $listing->display_name }}</a></h3>
        <p class="text-sm text-muted">{{ $listing->cities->first()?->name }}, {{ $listing->country->name }}</p>
        <p class="mt-1 text-sm text-muted">{{ $listing->agency ? 'With '.$listing->agency->name : 'Independent' }}</p>
    </div>
</li>
