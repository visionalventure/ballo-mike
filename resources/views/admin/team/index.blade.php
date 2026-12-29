<x-layout title="Team and safety">
    <p class="text-sm"><a href="{{ route('admin.dashboard') }}">Admin</a></p>
    <h1>Team and safety</h1>

    @php($missing = collect(\App\Domain\Safety\Models\SafetyContact::ROLES)->reject(fn ($label, $role) => $contacts->has($role)))
    @if ($missing->isNotEmpty() || $incomplete->isNotEmpty())
        <p class="mt-4 rounded-control border border-danger p-3 text-sm text-danger">Not ready:
            @if ($missing->isNotEmpty()) no {{ $missing->map(fn ($l) => strtolower($l))->join(', ', ' or ') }} named. @endif
            @if ($incomplete->isNotEmpty()) Emergency details are incomplete for {{ $incomplete->join(', ') }}. @endif</p>
    @endif

    <section class="card mt-6" aria-labelledby="contacts">
        <h2 id="contacts">Safety roles</h2>
        <p class="mt-1 text-sm text-muted">Encrypted, and seen only here and by moderators on the reports page. The safety lead and deputy are emailed about serious reports. Leave a name blank to clear a role.</p>
        <form method="POST" action="{{ route('admin.team.contacts') }}" class="mt-4 space-y-5">
            @csrf @method('PUT')
            @foreach (\App\Domain\Safety\Models\SafetyContact::ROLES as $role => $label)
                <fieldset>
                    <legend class="label">{{ $label }}
                        @if ($contacts->has($role) && in_array($role, \App\Domain\Safety\Models\SafetyContact::ALERTED, true))
                            <span class="badge {{ $canAct[$role] ? 'badge-on' : 'border-danger text-danger' }}">{{ $canAct[$role] ? 'Can open reports' : 'Cannot open reports yet' }}</span>
                        @endif
                    </legend>
                    <div class="grid gap-2 sm:grid-cols-3">
                        @foreach (['name' => 'name', 'phone' => 'phone', 'email' => 'email'] as $key => $word)
                            <input class="input" name="contacts[{{ $role }}][{{ $key }}]" type="{{ $key === 'email' ? 'email' : 'text' }}"
                                aria-label="{{ $label }} {{ $word }}" placeholder="{{ ucfirst($word) }}" value="{{ old("contacts.$role.$key", $contacts->get($role)?->{$key}) }}">
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            <button class="btn">Save safety roles</button>
        </form>
    </section>

    <section class="card mt-6" aria-labelledby="staff">
        <h2 id="staff">Staff access</h2>
        <p class="mt-1 text-sm text-muted">Moderators decide reports, listings and photos. Verification specialists check ID documents. A deputy needs moderator access to act.</p>
        <ul class="mt-3 space-y-2">
            @foreach ($staff as $person)
                <li class="flex flex-wrap items-center gap-2">
                    <span class="min-w-52 flex-1 break-all">{{ $person->name }} <span class="text-sm text-muted">{{ $person->email }}</span>
                        @unless ($person->hasEnabledTwoFactorAuthentication())<span class="badge">Two-factor not on</span>@endunless</span>
                    @foreach ($person->roles as $role)
                        @if ($role->name === 'super_admin')
                            <span class="badge">Super administrator</span>
                        @elseif (in_array($role->name, ['moderator', 'verification_specialist'], true))
                            <form method="POST" action="{{ route('admin.team.revoke', [$person, $role->name]) }}">@csrf @method('DELETE')
                                <button class="btn btn-quiet">Remove {{ str_replace('_', ' ', $role->name) }}<span class="sr-only"> from {{ $person->name }}</span></button></form>
                        @endif
                    @endforeach
                </li>
            @endforeach
        </ul>
        <form method="POST" action="{{ route('admin.team.grant') }}" class="mt-5 grid gap-3 sm:grid-cols-3">
            @csrf
            <x-field name="staff_email" label="Email of an existing account" type="email" required />
            <div><label class="label" for="role">Access</label>
                <select class="input" id="role" name="role">
                    <option value="moderator">Moderator</option>
                    <option value="verification_specialist">Verification specialist</option>
                </select></div>
            <div class="flex items-end"><button class="btn w-full">Give access</button></div>
        </form>
    </section>

    <section class="card mt-6" aria-labelledby="countries">
        <h2 id="countries">Emergency details by country</h2>
        <ul class="mt-3">
            @forelse ($countries as $country)
                <li class="flex flex-wrap items-center gap-2"><a class="nav-link flex-1" href="{{ route('admin.team.country', $country) }}">{{ $country->name }}</a>
                    <span class="badge {{ $incomplete->contains($country->name) ? '' : 'badge-on' }}">{{ $incomplete->contains($country->name) ? 'Incomplete' : 'Filled in' }}</span></li>
            @empty
                <li class="text-muted">Add a country first.</li>
            @endforelse
        </ul>
    </section>
</x-layout>
