<x-layout title="Admin">
    <h1>Admin</h1>
    <nav aria-label="Admin" class="mt-3 flex gap-4 text-sm">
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
        <p class="card mt-6 text-muted">Tools for your role arrive in a later release.</p>
    @endcan
</x-layout>
