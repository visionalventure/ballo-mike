<x-layout title="Create account" narrow>
    <h1>Create account</h1>
    @if ($countries->isEmpty())
        <p class="card mt-6">Accounts cannot be created yet: the directory is not open in any country.</p>
    @else
    <form method="POST" action="{{ route('register.store') }}" class="card mt-6 space-y-4">
        @csrf
        <x-field name="name" label="Name" autocomplete="name" required maxlength="100" />
        <x-field name="email" label="Email" type="email" autocomplete="username" required />
        <div>
            <label class="label" for="country_id">Country you are from</label>
            <select class="input" id="country_id" name="country_id" required>
                <option value="">Choose a country</option>
                @foreach ($countries as $country)<option value="{{ $country->id }}" @selected(old('country_id') === $country->id)>{{ $country->name }}</option>@endforeach
            </select>
            @error('country_id')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
        </div>
        <x-field name="whatsapp_number" label="WhatsApp number, with country code" type="tel" autocomplete="tel" required />
        <x-field name="password" label="Password (12 characters or more)" type="password" autocomplete="new-password" required minlength="12" />
        <x-field name="password_confirmation" label="Repeat password" type="password" autocomplete="new-password" required />
        <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="adult" value="1" class="size-4" required> I am 18 or older</label>
        @if ($documents->isNotEmpty())
            <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="terms" value="1" class="size-4" required>
                <span>I accept the @foreach ($documents as $document)<a href="{{ route('page', $document->slug) }}" target="_blank" rel="noopener">{{ strtolower($document->title) }}</a>{{ $loop->last ? '' : ' and ' }}@endforeach</span></label>
        @endif
        <button class="btn w-full">Create account</button>
    </form>
    @endif
</x-layout>
