<x-layout :title="$profile->display_name" :description="\Illuminate\Support\Str::limit($profile->description ?? '', 150)"
    :canonical="$preview ? null : route('listing', $profile->slug)" :noindex="$preview">
    @if ($preview)
        <p class="mb-4 rounded-control border border-line bg-surface p-3 text-sm">Preview. Only you, your agency and moderators can see this page.
            <a href="{{ route('account.listings.edit', $profile) }}">Back to editing</a></p>
    @else
        <nav aria-label="Breadcrumb" class="text-sm">
            <a href="{{ route('browse.country', strtolower($profile->country->iso_code)) }}">{{ $profile->country->name }}</a>
            @if ($city = $profile->cities->first()) / <a href="{{ route('browse.city', [strtolower($profile->country->iso_code), $city->slug]) }}">{{ $city->name }}</a>@endif
        </nav>
    @endif
    <h1 class="font-display mt-1 break-words">{{ $profile->display_name }}</h1>
    <p class="text-muted">{{ collect([$profile->gender?->name, $profile->owner->age() ? $profile->owner->age().' years old' : null])->filter()->join(', ') }}</p>
    <p class="text-muted">{{ $profile->cities->first()?->name }}, {{ $profile->country->name }}
        @if ($profile->agency) · With <a href="{{ route('agency', $profile->agency->slug) }}">{{ $profile->agency->name }}</a>@endif</p>

    @unless ($preview)
        <p class="mt-3 text-sm"><span class="badge badge-on">Required checks complete</span>
            This listing passed the checks required in {{ $profile->country->name }}
            ({{ implode(', ', $profile->country->rule->required_verifications) }}) and was reviewed by a moderator. It is not an endorsement.</p>
    @endunless

    @if (! $preview && auth()->check())
        @php($saved = \Illuminate\Support\Facades\DB::table('saved_profiles')->where('user_id', auth()->id())->where('profile_id', $profile->id)->exists())
        <form method="POST" action="{{ route($saved ? 'account.saved.destroy' : 'account.saved.store', $profile->slug) }}" class="mt-3">
            @csrf @if ($saved) @method('DELETE') @endif
            <button class="btn btn-quiet">{{ $saved ? 'Remove from saved' : 'Save profile' }}</button>
        </form>
    @endif

    @if ($profile->photos->isNotEmpty())
        <ul class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3" aria-label="Photos">
            @foreach ($profile->photos as $photo)
                <li class="{{ $loop->first ? 'col-span-2 row-span-2' : '' }}">
                    <a href="{{ $photo->url('large') }}"><img src="{{ $photo->url($loop->first ? 'large' : 'card') }}" alt="Photo {{ $loop->iteration }} of {{ $profile->display_name }}" class="aspect-[4/5] w-full rounded-card object-cover object-top"></a>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card lg:col-span-2" aria-labelledby="about">
            <h2 id="about">About</h2>
            <p class="mt-2 whitespace-pre-line break-words">{{ $profile->description }}</p>
            <h2 class="mt-6">Services</h2>
            <ul class="mt-2 flex flex-wrap gap-2">@foreach ($profile->services as $service)<li class="badge">{{ $service->name }}</li>@endforeach</ul>
        </section>

        <div class="space-y-6">
            @if ($profile->rates->isNotEmpty())
                <section class="card" aria-labelledby="rates">
                    <h2 id="rates">Rates</h2>
                    <dl class="mt-2">@foreach ($profile->rates as $rate)<div class="flex justify-between gap-3 py-1"><dt>{{ $rate->label }}</dt><dd class="font-medium">{{ $rate->formatted() }}</dd></div>@endforeach</dl>
                </section>
            @endif

            <section class="card" aria-labelledby="contact">
                <h2 id="contact">Contact</h2>
                @if ($revealed !== null)
                    <dl class="mt-2">@forelse ($revealed as $contact)<div class="py-1"><dt class="text-sm text-muted">{{ \App\Domain\Profiles\Models\ContactPreference::METHODS[$contact->method] }}</dt><dd class="break-all">{{ $contact->value }}</dd></div>@empty<p>No contact details are shown.</p>@endforelse</dl>
                @elseif ($preview)
                    <p class="mt-2 text-sm text-muted">Visitors see a button that shows the contacts you marked as shown:
                        {{ $profile->contacts->where('is_public', true)->map(fn ($c) => \App\Domain\Profiles\Models\ContactPreference::METHODS[$c->method])->join(', ') ?: 'none' }}.</p>
                @elseif ($profile->contacts->where('is_public', true)->isEmpty())
                    <p class="mt-2 text-sm text-muted">No contact details are shown.</p>
                @else
                    <form method="POST" action="{{ route('listing.contact', $profile->slug) }}" class="mt-3">@csrf <button class="btn w-full">Show contact details</button></form>
                @endif
            </section>
        </div>
    </div>

    @unless ($preview)
        <p class="mt-6 text-sm"><a class="nav-link underline" href="{{ route('listing.report', $profile->slug) }}" rel="nofollow">Report this listing</a></p>
    @endunless
</x-layout>
