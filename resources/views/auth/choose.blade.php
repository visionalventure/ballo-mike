<x-layout title="Create account">
    <div class="mx-auto max-w-xl">
        <p class="text-sm text-muted">Create your account</p>
        <h1>What are you here to do?</h1>
        <ul class="mt-6 space-y-3">
            <li class="card">
                <h2>Create my own profile</h2>
                <p class="mt-1 text-sm text-muted">Advertise yourself and receive enquiries.</p>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div><a class="btn w-full" href="{{ route('register.form', 'profile') }}">Quick setup</a><p class="mt-1 text-xs text-muted">The essentials now, the rest later.</p></div>
                    <div><a class="btn btn-quiet w-full" href="{{ route('register.form', ['type' => 'profile', 'setup' => 'full']) }}">Full setup</a><p class="mt-1 text-xs text-muted">Description, services and rates too.</p></div>
                </div>
            </li>
            <li class="card">
                <h2>Manage profiles for other people</h2>
                <p class="mt-1 text-sm text-muted">Prepare and manage profiles as an agency. Each person passes their own identity check and approves their profile.</p>
                <a class="btn btn-quiet mt-4" href="{{ route('register.form', 'agency') }}">Set up an agency account</a>
            </li>
            <li class="card">
                <h2>Browse and save profiles</h2>
                <p class="mt-1 text-sm text-muted">Keep the profiles you want to come back to. Free.</p>
                <a class="btn btn-quiet mt-4" href="{{ route('register.form', 'browse') }}">Create a browsing account</a>
            </li>
        </ul>
        <p class="mt-6 text-sm">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
    </div>
</x-layout>
