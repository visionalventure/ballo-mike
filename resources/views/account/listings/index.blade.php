<x-layout title="My listings">
    <h1>My listings</h1>
    @unless (auth()->user()->isApproved())<p class="mt-3">You can draft now. A listing is reviewed once your <a href="{{ route('account.verification') }}">identity check</a> is approved.</p>@endunless
    <ul class="mt-6 space-y-3">
        @forelse ($listings as $listing)
            <li class="card flex flex-wrap items-center justify-between gap-3">
                <div><a href="{{ route('account.listings.edit', $listing) }}">{{ $listing->display_name }}</a> <span class="text-sm text-muted">{{ $listing->country->name }}</span></div>
                <span class="badge {{ $listing->status->value === 'published' ? 'badge-on' : '' }}">{{ $listing->status->label() }}</span>
            </li>
        @empty
            <li class="card text-muted">You have no listings yet.</li>
        @endforelse
    </ul>

    <section class="card mt-6 max-w-md" aria-labelledby="new">
        <h2 id="new">Create your listing</h2>
        @if ($countries->isEmpty())
            <p class="mt-2 text-muted">Listings cannot be created yet: the directory is not open in any country.</p>
        @else
            <p class="mt-2 text-sm text-muted">A listing is for you only. Do not create one for another person.</p>
            <form method="POST" action="{{ route('account.listings.store') }}" class="mt-4 space-y-3">
                @csrf
                <div><label class="label" for="country_id">Country</label>
                    <select class="input" id="country_id" name="country_id">@foreach ($countries as $country)<option value="{{ $country->id }}">{{ $country->name }}</option>@endforeach</select></div>
                <x-field name="display_name" label="Display name" required maxlength="60" />
                <button class="btn">Create draft</button>
            </form>
        @endif
    </section>
</x-layout>
