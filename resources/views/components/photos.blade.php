@props(['profile', 'photos'])
@php($mine = $profile->owner_id === auth()->id())
<section class="card mt-6" aria-labelledby="photos">
    <h2 id="photos">Photos</h2>
    <p class="mt-1 text-sm text-muted">Each photo is checked before it is shown. Up to {{ config('media.max_per_listing') }}, JPG, PNG or WebP, {{ intdiv(config('media.max_kilobytes'), 1024) }} MB each, at least {{ config('media.min_dimension') }} pixels wide and tall. Location and other hidden details are removed.</p>
    <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ($photos as $photo)
            <li class="rounded-card border border-line p-2">
                @if (in_array($photo->status, ['pending', 'approved'], true))
                    <img src="{{ $photo->url('thumb') }}" alt="Photo {{ $loop->iteration }}" class="aspect-square w-full rounded-control object-cover">
                @endif
                <p class="mt-2 text-sm">{{ ['processing' => 'Being processed', 'pending' => 'Awaiting review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'failed' => 'Not accepted'][$photo->status] }}</p>
                @if ($photo->reason)<p class="text-xs text-danger">{{ $photo->reason }}</p>@endif
                @unless ($photo->owner_approved_at)<p class="text-xs">Waiting for the listed person to allow it.</p>@endunless
                <div class="mt-2 flex flex-wrap gap-1">
                    @if ($mine && ! $photo->owner_approved_at)
                        <form method="POST" action="{{ route('account.photos.allow', [$profile, $photo]) }}">@csrf <button class="btn">Allow</button></form>
                    @endif
                    @if ($photo->status === 'approved' && ! $loop->first)
                        <form method="POST" action="{{ route('account.photos.main', [$profile, $photo]) }}">@csrf <button class="btn btn-quiet">Make main</button></form>
                    @endif
                    <form method="POST" action="{{ route('account.photos.destroy', [$profile, $photo]) }}">@csrf @method('DELETE') <button class="btn btn-quiet">Remove<span class="sr-only"> photo {{ $loop->iteration }}</span></button></form>
                </div>
            </li>
        @endforeach
    </ul>
    @if ($profile->status->isEditable())
        <form method="POST" action="{{ route('account.photos.store', $profile) }}" enctype="multipart/form-data" class="mt-4 space-y-3">
            @csrf
            <x-field name="photo" label="Add a photo" type="file" accept="image/jpeg,image/png,image/webp" required />
            <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="consent" value="1" class="size-4" required>
                {{ $mine ? 'This is me, I was 18 or older when it was taken, and I want it shown' : 'This shows the listed person, taken as an adult, and they agreed to it' }}</label>
            <button class="btn">Upload photo</button>
        </form>
    @endif
</section>
