<x-layout title="Create account" narrow>
    <h1>Create account</h1>
    <form method="POST" action="{{ route('register.store') }}" class="card mt-6 space-y-4">
        @csrf
        <x-field name="name" label="Name" autocomplete="name" required maxlength="100" />
        <x-field name="email" label="Email" type="email" autocomplete="username" required />
        <x-field name="password" label="Password (12 characters or more)" type="password" autocomplete="new-password" required minlength="12" />
        <x-field name="password_confirmation" label="Repeat password" type="password" autocomplete="new-password" required />
        <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="adult" value="1" class="size-4" required> I am 18 or older</label>
        @if ($documents->isNotEmpty())
            <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="terms" value="1" class="size-4" required>
                <span>I accept the @foreach ($documents as $document)<a href="{{ route('page', $document->slug) }}" target="_blank" rel="noopener">{{ strtolower($document->title) }}</a>{{ $loop->last ? '' : ' and ' }}@endforeach</span></label>
        @endif
        <button class="btn w-full">Create account</button>
    </form>
</x-layout>
