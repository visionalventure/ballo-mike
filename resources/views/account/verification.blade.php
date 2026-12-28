<x-layout title="Identity check">
    <div class="mx-auto max-w-xl">
        <h1>Identity check</h1>
        @if (! $approved && auth()->user()->account_type !== 'browse')
            <x-steps :current="2" :steps="['Your details', 'Identity check', auth()->user()->account_type === 'agency' ? 'Register your agency' : 'Review and publish']" />
        @endif
        @unless (auth()->user()->hasVerifiedEmail())<p class="mt-3 text-sm">Also open the link we emailed you; you need it before you can continue after this step.</p>@endunless
        @if ($approved)
            <p class="card mt-6"><span class="badge badge-on">Account approved</span> Your age and identity have been checked.</p>
        @elseif ($latest?->status === 'pending')
            <p class="card mt-6">Your documents are waiting to be checked. We will email you.</p>
        @else
            @if ($latest?->reason)<p role="alert" class="mt-4 rounded-control border border-danger p-3 text-sm text-danger">Not approved: {{ $latest->reason }}</p>@endif
            <form method="POST" action="{{ route('account.verification.store') }}" enctype="multipart/form-data" class="card mt-6 space-y-4">
                @csrf
                <p class="text-sm">Before you can list, a member of our team checks that you are an adult and who you say you are. Send clear photos (JPG, PNG or WebP, up to {{ intdiv(config('verification.max_kilobytes'), 1024) }} MB each) of any official photo ID that shows your date of birth.</p>
                <p class="text-sm text-muted">They are stored encrypted, seen only by the staff who check them, and deleted as soon as a decision is made.</p>
                <x-field name="id_front" label="ID, front" type="file" accept="image/jpeg,image/png,image/webp" required />
                <x-field name="id_back" label="ID, back (if it has one)" type="file" accept="image/jpeg,image/png,image/webp" />
                @if (config('verification.require_photo_with_id'))
                    <x-field name="photo_with_id" label="A photo of you holding the same ID" type="file" accept="image/jpeg,image/png,image/webp" required />
                @endif
                <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="consent" value="1" class="size-4" required> I agree that staff may look at these to check my age and identity</label>
                <button class="btn w-full">Send for checking</button>
            </form>
        @endif
    </div>
</x-layout>
