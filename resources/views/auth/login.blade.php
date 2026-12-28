<x-layout title="Sign in" narrow>
    <h1>Sign in</h1>
    <form method="POST" action="{{ route('login.store') }}" class="card mt-6 space-y-4">
        @csrf
        <x-field name="email" label="Email" type="email" autocomplete="username" required autofocus />
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
        <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="remember" class="size-4"> Keep me signed in</label>
        <button class="btn w-full">Sign in</button>
        <p class="text-sm"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
    </form>
</x-layout>
