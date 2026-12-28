<x-layout title="Verify your email" narrow>
    <h1>Verify your email</h1>
    <div class="card mt-6 space-y-4">
        <p>Open the link we sent to your email address. This confirms your email only, not your identity or age.</p>
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="btn w-full">Send the link again</button>
        </form>
    </div>
</x-layout>
