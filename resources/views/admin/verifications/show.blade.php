<x-layout :title="'Check '.$check->user->name">
    <p class="text-sm"><a href="{{ route('admin.verifications.index') }}">Identity checks</a></p>
    <h1 class="break-words">{{ $check->user->name }}</h1>
    <p class="text-sm text-muted">{{ $check->user->email }} · {{ $country?->name }} · WhatsApp {{ $check->user->whatsapp_number }}</p>

    @if ($check->status !== 'pending')
        <p class="card mt-6">Already dealt with: {{ $check->status }}.</p>
    @elseif ($check->user_id === auth()->id())
        <p class="card mt-6">These are your own documents, so someone else must check them.</p>
    @else
        @foreach (\App\Domain\Verification\Models\VerificationRequest::KINDS as $kind => $label)
            @if (isset($check->documents[$kind]))
                <figure class="card mt-4"><figcaption class="mb-2 font-semibold">{{ $label }}</figcaption>
                    <img src="{{ route('admin.verifications.document', [$check, $kind]) }}" alt="{{ $label }}" class="max-w-full"></figure>
            @endif
        @endforeach
        @if ($check->user->date_of_birth)<p class="card mt-4">Date of birth given at sign-up: <strong>{{ \Illuminate\Support\Carbon::parse($check->user->date_of_birth)->format('j F Y') }}</strong>. Enter the one on the ID; it replaces this.</p>@endif
        <form method="POST" action="{{ route('admin.verifications.decide', $check) }}" class="card mt-4 max-w-md space-y-3">
            @csrf
            <x-field name="born_on" label="Date of birth on the ID" type="date" />
            <x-field name="expires_on" label="ID expiry date (if it has one)" type="date" />
            <x-field name="reason" label="Reason, if rejecting (the person reads this)" maxlength="1000" />
            <div class="flex flex-wrap gap-3">
                <button class="btn" name="decision" value="approve">Approve account</button>
                <button class="btn btn-quiet" name="decision" value="reject">Reject</button>
                <button class="btn btn-quiet" name="decision" value="under_age">Under age: reject and suspend</button>
            </div>
        </form>
    @endif
</x-layout>
