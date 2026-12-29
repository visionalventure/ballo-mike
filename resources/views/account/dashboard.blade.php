<x-layout title="Account">
    <h1>Your account</h1>
    <dl class="card mt-6 grid gap-4 sm:grid-cols-2">
        <div><dt class="text-sm text-muted">Name</dt><dd>{{ auth()->user()->name }}</dd></div>
        <div><dt class="text-sm text-muted">Email</dt><dd>{{ auth()->user()->email }} <span class="badge badge-on">Email verified</span></dd></div>
        <div><dt class="text-sm text-muted">Identity check</dt><dd><a href="{{ route('account.verification') }}">{{ auth()->user()->isApproved() ? 'Approved' : 'Not yet approved' }}</a></dd></div>
        <div><dt class="text-sm text-muted">Saved</dt><dd><a href="{{ route('account.saved') }}">Saved profiles</a> · <a href="{{ route('account.searches') }}">Saved searches</a></dd></div>
    </dl>
    <p class="mt-4"><a href="{{ route('account.settings') }}">Change your name, email or WhatsApp number</a></p>
</x-layout>
