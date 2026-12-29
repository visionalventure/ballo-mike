<x-layout title="Admin">
    <h1>Admin</h1>
    <nav aria-label="Admin" class="mt-3 flex flex-wrap gap-4 text-sm">
        @can('verifications.review')<a href="{{ route('admin.verifications.index') }}">Identity checks</a>@endcan
        @can('listings.moderate')<a href="{{ route('admin.reports.index') }}">Reports</a>@endcan
        @can('listings.moderate')<a href="{{ route('admin.photos.index') }}">Photo review</a>@endcan
        @can('listings.moderate')<a href="{{ route('admin.reviews.index') }}">Review queue</a>@endcan
        @can('team.manage')<a href="{{ route('admin.team.index') }}">Team and safety</a>@endcan
        @can('tiers.manage')<a href="{{ route('admin.tiers.index') }}">Tiers</a>@endcan
        @can('pages.manage')<a href="{{ route('admin.pages.index') }}">Pages</a>@endcan
        @can('countries.manage')<a href="{{ route('admin.countries.index') }}">Countries</a>@endcan
        @can('audit.view')<a href="{{ route('admin.audit') }}">Audit log</a>@endcan
    </nav>
    @can('countries.manage')
        <dl class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ($stats as $label => $value)
                <div class="card"><dt class="text-sm text-muted">{{ $label }}</dt><dd class="font-display mt-1 text-3xl">{{ number_format($value) }}</dd></div>
            @endforeach
        </dl>
    @else
        @if (auth()->user()->canAny(['listings.moderate', 'verifications.review']) === false)<p class="card mt-6 text-muted">Tools for your role arrive in a later release.</p>@endif
    @endcan
</x-layout>
