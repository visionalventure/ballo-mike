<x-layout title="Confirm your password" narrow>
    <h1>Confirm your password</h1>
    <form method="POST" action="{{ route('password.confirm.store') }}" class="card mt-6 space-y-4">
        @csrf
        <p class="text-sm text-muted">This action is sensitive. Enter your password, then repeat what you were doing.</p>
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required autofocus />
        <button class="btn w-full">Confirm</button>
    </form>
</x-layout>
