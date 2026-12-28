<x-layout title="Security">
    <h1>Security</h1>

    <section class="card mt-6" aria-labelledby="tfa">
        <h2 id="tfa">Two-factor authentication
            <span class="badge {{ $user->hasEnabledTwoFactorAuthentication() ? 'badge-on' : '' }}">{{ $user->hasEnabledTwoFactorAuthentication() ? 'On' : 'Off' }}</span>
        </h2>

        @if (! $user->two_factor_secret)
            <form method="POST" action="{{ route('two-factor.enable') }}" class="mt-4">@csrf <button class="btn">Turn on</button></form>
        @else
            @if (! $user->two_factor_confirmed_at)
                <p class="mt-3 text-sm">Scan this with an authenticator app, then enter the code it shows.</p>
                <div class="mt-3 w-48">{!! $user->twoFactorQrCodeSvg() !!}</div>
                <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-4 max-w-xs space-y-3">
                    @csrf
                    <x-field name="code" label="Code" inputmode="numeric" autocomplete="one-time-code" bag="confirmTwoFactorAuthentication" required />
                    <button class="btn">Confirm</button>
                </form>
            @endif
            @if (session('auth.password_confirmed_at') && time() - session('auth.password_confirmed_at') < config('auth.password_timeout'))
                <h3 class="mt-5 font-semibold">Recovery codes</h3>
                <p class="text-sm text-muted">Store these somewhere safe. Each works once.</p>
                <ul class="mt-2 font-mono text-sm">@foreach ($user->recoveryCodes() as $code)<li>{{ $code }}</li>@endforeach</ul>
                <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}" class="mt-3">@csrf <button class="btn btn-quiet">New recovery codes</button></form>
            @else
                <p class="mt-4 text-sm"><a href="{{ route('password.confirm') }}">Confirm your password</a> to see recovery codes.</p>
            @endif
            <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-4">@csrf @method('DELETE') <button class="btn btn-quiet">Turn off</button></form>
        @endif
    </section>

    <section class="card mt-6" aria-labelledby="pw">
        <h2 id="pw">Change password</h2>
        <form method="POST" action="{{ route('user-password.update') }}" class="mt-4 max-w-sm space-y-3">
            @csrf @method('PUT')
            <x-field name="current_password" label="Current password" type="password" autocomplete="current-password" bag="updatePassword" required />
            <x-field name="password" label="New password" type="password" autocomplete="new-password" bag="updatePassword" required minlength="12" />
            <x-field name="password_confirmation" label="Repeat new password" type="password" autocomplete="new-password" bag="updatePassword" required />
            <button class="btn">Update password</button>
        </form>
    </section>

    <section class="card mt-6" aria-labelledby="sessions">
        <h2 id="sessions">Signed-in devices</h2>
        <ul class="mt-3 divide-y divide-line">
            @foreach ($sessions as $session)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                    <div class="min-w-0">
                        <p class="break-all">{{ \Illuminate\Support\Str::limit($session->agent ?: 'Unknown device', 90) }}</p>
                        <p class="text-muted">{{ $session->ip }} · {{ $session->lastSeen }}</p>
                    </div>
                    @if ($session->current)
                        <span class="badge badge-on">This device</span>
                    @else
                        <form method="POST" action="{{ route('account.sessions.destroy', $session->key) }}">@csrf @method('DELETE') <button class="btn btn-quiet">Sign out</button></form>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
</x-layout>
