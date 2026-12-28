<x-layout title="Agency">
    <h1>Agency</h1>

    @foreach ($invitations as $invitation)
        <section class="card mt-6">
            <h2>Invitation from {{ $invitation->agency->name }}</h2>
            @if ($invitation->description)<p class="mt-2 whitespace-pre-line text-sm">{{ $invitation->description }}</p>@endif
            <form method="POST" action="{{ route('account.agency.accept', $invitation) }}" class="mt-3 flex flex-wrap items-end gap-3">
                @csrf
                @if ($invitation->kind === 'listing')
                    <div><label class="label" for="p-{{ $invitation->id }}">Affiliate one of your listings</label>
                        <select class="input" id="p-{{ $invitation->id }}" name="profile_id">
                            @if ($invitation->display_name)<option value="">The profile they prepared: {{ $invitation->display_name }}</option>@endif
                            @foreach ($myListings->where('country_id', $invitation->agency->country_id) as $listing)<option value="{{ $listing->id }}">{{ $listing->display_name }}</option>@endforeach
                        </select></div>
                @else
                    <p>Join as a manager.</p>
                @endif
                <button class="btn">Accept</button>
            </form>
        </section>
    @endforeach

    @foreach ($agencies as $agency)
        @php($owner = $roles[$agency->id] === 'owner')
        <section class="card mt-6">
            <h2>{{ $agency->name }} <span class="badge {{ $agency->status === 'approved' ? 'badge-on' : '' }}">{{ ucfirst(str_replace('_', ' ', $agency->status)) }}</span></h2>
            <p class="text-sm text-muted">{{ $agency->country->name }}</p>
            @if ($agency->status_reason)<p class="mt-2 text-sm text-danger">Moderator note: {{ $agency->status_reason }}</p>@endif

            <h3 class="mt-4 font-semibold">Listings</h3>
            <ul class="divide-y divide-line">
                @forelse ($agency->profiles as $listing)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-2">
                        <span><a href="{{ route('account.listings.edit', $listing) }}">{{ $listing->display_name }}</a> <span class="badge">{{ $listing->status->label() }}</span></span>
                        @if ($owner)<form method="POST" action="{{ route('account.agency.release', [$agency, $listing]) }}">@csrf @method('DELETE') <button class="btn btn-quiet">Remove<span class="sr-only"> {{ $listing->display_name }}</span></button></form>@endif
                    </li>
                @empty
                    <li class="py-2 text-muted">No one has affiliated a listing yet.</li>
                @endforelse
            </ul>

            @if ($owner)
                <h3 class="mt-4 font-semibold">Managers</h3>
                <ul>
                    @foreach ($agency->members->where('pivot.role', 'manager') as $member)
                        <li class="flex items-center justify-between gap-3 py-1">{{ $member->name }}
                            <form method="POST" action="{{ route('account.agency.remove-manager', [$agency, $member]) }}">@csrf @method('DELETE') <button class="btn btn-quiet">Remove<span class="sr-only"> {{ $member->name }}</span></button></form></li>
                    @endforeach
                </ul>

                <form method="POST" action="{{ route('account.agency.invite', $agency) }}" class="mt-4 flex flex-wrap items-end gap-3">
                    @csrf
                    <div class="min-w-52 flex-1"><label class="label" for="email-{{ $agency->id }}">Invite by email</label><input class="input" type="email" name="email" id="email-{{ $agency->id }}" required></div>
                    <div><label class="label" for="kind-{{ $agency->id }}">To</label>
                        <select class="input" name="kind" id="kind-{{ $agency->id }}"><option value="listing">affiliate their own listing</option><option value="manager">help manage the agency</option></select></div>
                    <details class="w-full">
                        <summary class="min-h-11 cursor-pointer text-sm">Prepare their profile for them (optional)</summary>
                        <div class="mt-2 max-w-md space-y-3">
                            <div><label class="label" for="dn-{{ $agency->id }}">Display name</label><input class="input" id="dn-{{ $agency->id }}" name="display_name" maxlength="60"></div>
                            <div><label class="label" for="ct-{{ $agency->id }}">City</label><select class="input" id="ct-{{ $agency->id }}" name="city_id"><option value="">Not set</option>@foreach ($agency->country->cities->sortBy('name') as $city)<option value="{{ $city->id }}">{{ $city->name }}</option>@endforeach</select></div>
                            <div><label class="label" for="ds-{{ $agency->id }}">Description</label><textarea class="input py-2" rows="3" id="ds-{{ $agency->id }}" name="description" maxlength="4000"></textarea></div>
                            <p class="text-xs text-muted">It stays private until that person passes their identity check, accepts, and publishes it.</p>
                        </div>
                    </details>
                    <button class="btn">Invite</button>
                </form>
                @if ($agency->invitations->isNotEmpty())<p class="mt-2 text-sm text-muted">Waiting: {{ $agency->invitations->pluck('email')->join(', ') }}</p>@endif

                <form method="POST" action="{{ route('account.agency.update', $agency) }}" class="mt-6 max-w-md space-y-3">
                    @csrf @method('PUT')
                    <div><label class="label" for="name-{{ $agency->id }}">Agency name</label><input class="input" id="name-{{ $agency->id }}" name="name" value="{{ $agency->name }}" required maxlength="80"></div>
                    <div><label class="label" for="desc-{{ $agency->id }}">Description</label><textarea class="input py-2" rows="4" id="desc-{{ $agency->id }}" name="description" maxlength="2000">{{ $agency->description }}</textarea></div>
                    <p class="text-xs text-muted">Changes are reviewed again before the agency page is shown.</p>
                    <button class="btn btn-quiet">Save agency</button>
                </form>
            @endif
        </section>
    @endforeach

    @unless (auth()->user()->isApproved())
        <p class="card mt-6">To register or join an agency your account must be approved first. <a href="{{ route('account.verification') }}">Identity check</a></p>
    @elseif ($roles->doesntContain('owner') && $countries->isNotEmpty())
        <section class="card mt-6 max-w-md" aria-labelledby="new-agency">
            <h2 id="new-agency">Register an agency</h2>
            <form method="POST" action="{{ route('account.agency.store') }}" class="mt-4 space-y-3">
                @csrf
                <div><label class="label" for="country_id">Country</label>
                    <select class="input" id="country_id" name="country_id">@foreach ($countries as $country)<option value="{{ $country->id }}">{{ $country->name }}</option>@endforeach</select></div>
                <x-field name="name" label="Agency name" required maxlength="80" />
                <div><label class="label" for="description">Description</label><textarea class="input py-2" rows="4" id="description" name="description" maxlength="2000">{{ old('description') }}</textarea></div>
                <button class="btn">Register</button>
            </form>
        </section>
    @elseif ($agencies->isEmpty())
        <p class="card mt-6 text-muted">Agencies cannot be registered yet: the directory is not open in any country.</p>
    @endunless
</x-layout>
