<x-layout title="Settings">
    <p class="text-sm"><a href="{{ route('account') }}">Your account</a></p>
    <h1>Settings</h1>

    <form method="POST" action="{{ route('account.settings.update') }}" class="card mt-6 max-w-lg space-y-4">
        @csrf @method('PUT')
        <x-field name="name" label="Name" :value="$user->name" autocomplete="name" maxlength="100" required />
        <x-field name="whatsapp_number" label="WhatsApp number for our team" :value="$user->whatsapp_number" autocomplete="tel" inputmode="tel" />
        <p class="text-sm text-muted">This does not change the contact details shown on a listing. Edit those on the listing.</p>
        <button class="btn">Save</button>
    </form>

    <section class="card mt-6 max-w-lg" aria-labelledby="email-heading">
        <h2 id="email-heading">Email address</h2>
        <p class="mt-1 break-all text-sm text-muted">Now: {{ $user->email }}</p>
        <form method="POST" action="{{ route('account.email.request') }}" class="mt-4 space-y-4">
            @csrf
            <x-field name="email" label="New email address" type="email" autocomplete="email" required />
            <button class="btn">Send confirmation link</button>
        </form>
    </section>

    <p class="mt-6 text-sm">Password, two-factor authentication and devices are under <a href="{{ route('account.security') }}">Security</a>.</p>
</x-layout>
