<x-layout title="Choose a new password" narrow>
    <h1>Choose a new password</h1>
    <form method="POST" action="{{ route('password.update') }}" class="card mt-6 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field name="email" label="Email" type="email" :value="$request->email" autocomplete="username" required />
        <x-field name="password" label="New password" type="password" autocomplete="new-password" required minlength="12" />
        <x-field name="password_confirmation" label="Repeat new password" type="password" autocomplete="new-password" required />
        <button class="btn w-full">Save password</button>
    </form>
</x-layout>
