<x-layout title="Create account">
    <div class="grid gap-10 {{ $recent ? 'lg:grid-cols-[minmax(0,26rem)_1fr]' : 'mx-auto max-w-xl' }}">
        <div>
            <p class="eyebrow">Create your account</p>
            <h1 class="mt-2">What are you here to do?</h1>
            <p class="mt-3 text-sm text-muted">Choose the account that matches what you want to do.</p>

            <div class="mt-6 divide-y divide-line overflow-hidden rounded-card border border-line">
                <details class="group">
                    <summary class="flex cursor-pointer list-none gap-4 border-l-2 border-transparent p-4 group-open:border-accent group-open:bg-accent/10">
                        <span aria-hidden="true" class="text-xs font-bold text-muted group-open:text-accent-soft">01</span>
                        <span class="flex-1"><span class="block font-semibold">Create my own profile</span>
                            <span class="block text-sm text-muted">Advertise yourself and receive enquiries.</span>
                            <span class="mt-1 block text-xs font-semibold text-muted">Quick or full setup</span></span>
                        <span aria-hidden="true" class="text-muted group-open:rotate-180">⌄</span>
                    </summary>
                    <div class="bg-surface p-4">
                        <p class="font-semibold">How would you like to start?</p>
                        <p class="text-xs text-muted">Both create the same profile. Choose how much to fill in now.</p>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <div class="rounded-card border border-accent bg-accent/10 p-3">
                                <p class="text-xs font-semibold uppercase text-accent-soft">Recommended</p>
                                <p class="my-2 text-sm text-muted">Start with the essentials. Add the rest later.</p>
                                <a class="btn w-full" href="{{ route('register.form', 'profile') }}">Quick setup</a>
                            </div>
                            <div class="rounded-card border border-line p-3">
                                <p class="text-xs font-semibold uppercase text-muted">Everything at once</p>
                                <p class="my-2 text-sm text-muted">Add your description, services and rates too.</p>
                                <a class="btn btn-quiet w-full" href="{{ route('register.form', ['type' => 'profile', 'setup' => 'full']) }}">Full setup</a>
                            </div>
                        </div>
                    </div>
                </details>
                @foreach ([
                    ['02', 'agency', 'Manage profiles for other people', 'Prepare and manage profiles as an agency.', 'Each person checks and approves their own'],
                    ['03', 'browse', 'Browse and save profiles', 'Keep the profiles you want to come back to.', 'Free'],
                ] as [$number, $type, $title, $text, $note])
                    <a href="{{ route('register.form', $type) }}" class="flex gap-4 border-l-2 border-transparent p-4 no-underline hover:border-accent hover:bg-raised">
                        <span aria-hidden="true" class="text-xs font-bold text-muted">{{ $number }}</span>
                        <span class="flex-1"><span class="block font-semibold">{{ $title }}</span>
                            <span class="block text-sm text-muted">{{ $text }}</span>
                            <span class="mt-1 block text-xs font-semibold text-muted">{{ $note }}</span></span>
                        <span aria-hidden="true" class="text-muted">→</span>
                    </a>
                @endforeach
            </div>
            <p class="mt-6 text-sm text-muted">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
        </div>

        @if ($recent)
            <aside aria-labelledby="showcase" class="relative flex min-h-96 flex-col justify-between overflow-hidden rounded-card border border-line bg-gradient-to-b from-raised to-canvas p-6">
                @if ($photo = $recent->photos->first())
                    <img src="{{ $photo->url('large') }}" alt="" class="absolute inset-0 size-full object-cover">
                    <span aria-hidden="true" class="absolute inset-0 bg-gradient-to-b from-canvas/85 via-canvas/40 to-canvas/95"></span>
                @endif
                <div class="relative">
                    <p class="eyebrow">Moderated directory</p>
                    <h2 id="showcase" class="mt-2 text-3xl">Reviewed profiles</h2>
                    @if ($city = $recent->cities->first())<p class="mt-2 text-muted">Discover profiles in <a href="{{ route('browse.city', [strtolower($recent->country->iso_code), $city->slug]) }}">{{ $city->name }}</a></p>@endif
                </div>
                <div class="relative mt-10">
                    <p class="eyebrow">Recently published</p>
                    <p class="font-display mt-1 text-4xl break-words"><a class="no-underline" href="{{ route('listing', $recent->slug) }}">{{ $recent->display_name }}</a></p>
                    <p class="mt-2 text-sm">{{ $recent->cities->first()?->name }}, {{ $recent->country->name }}</p>
                    <p class="mt-2 max-w-md text-sm text-muted">{{ \Illuminate\Support\Str::limit($recent->description ?? '', 120) }}</p>
                </div>
            </aside>
        @endif
    </div>
</x-layout>
