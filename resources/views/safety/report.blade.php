<x-layout title="Report a listing" noindex narrow>
    <h1>Report a listing</h1>
    <p class="mt-1 break-words text-muted">{{ $profile->display_name }}</p>
    <p class="mt-3 text-sm">If someone is in danger now, contact your local police or emergency number first.</p>
    <form method="POST" action="{{ route('listing.report.store', $profile->slug) }}" class="card mt-4 space-y-4">
        @csrf
        <fieldset>
            <legend class="label">What is wrong?</legend>
            @foreach (\App\Domain\Safety\Models\Report::REASONS as $value => $label)
                <label class="flex min-h-11 items-center gap-2 text-sm"><input type="radio" name="reason" value="{{ $value }}" required @checked(old('reason') === $value)> {{ $label }}</label>
            @endforeach
        </fieldset>
        <div><label class="label" for="details">Details (optional)</label>
            <textarea class="input py-2" id="details" name="details" rows="4" maxlength="2000">{{ old('details') }}</textarea></div>
        <x-field name="reporter_email" label="Your email (optional, if we may contact you)" type="email" maxlength="255" />
        <button class="btn w-full">Send report</button>
        <p class="text-xs text-muted">No account is needed. The listed person is not told who reported.</p>
    </form>
</x-layout>
