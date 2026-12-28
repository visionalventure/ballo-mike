<x-layout title="Stop alerts" noindex>
    <div class="card mx-auto max-w-md">
        <h1>Stop these emails?</h1>
        <p class="mt-2 text-muted">You will no longer hear about new results for this saved search.</p>
        <form method="POST" action="{{ url()->full() }}" class="mt-4">@csrf <button class="btn">Stop emails</button></form>
    </div>
</x-layout>
