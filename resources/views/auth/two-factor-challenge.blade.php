<x-layout title="Two-factor code" narrow>
    <h1>Two-factor code</h1>
    <form method="POST" action="{{ route('two-factor.login.store') }}" class="card mt-6 space-y-4">
        @csrf
        <x-field name="code" label="Code from your authenticator app" inputmode="numeric" autocomplete="one-time-code" />
        <x-field name="recovery_code" label="Or a recovery code" autocomplete="off" />
        <button class="btn w-full">Continue</button>
    </form>
</x-layout>
