<x-layout title="Reset password" narrow>
    <h1>Reset password</h1>
    <form method="POST" action="{{ route('password.email') }}" class="card mt-6 space-y-4">
        @csrf
        <x-field name="email" label="Email" type="email" autocomplete="username" required autofocus />
        <button class="btn w-full">Send reset link</button>
    </form>
</x-layout>
