<x-layout title="Audit log">
    <p class="text-sm"><a href="{{ route('admin.dashboard') }}">Admin</a></p>
    <h1>Audit log</h1>
    <div class="card mt-6 overflow-x-auto" tabindex="0" role="region" aria-label="Audit entries">
        <table class="table">
            <thead><tr><th scope="col">When (UTC)</th><th scope="col">Action</th><th scope="col">Actor</th><th scope="col">Details</th></tr></thead>
            <tbody>
                @forelse ($entries as $entry)
                    <tr>
                        <td class="whitespace-nowrap">{{ $entry->created_at->toDateTimeString() }}</td>
                        <td>{{ $entry->action }}</td>
                        <td class="font-mono text-xs">{{ $entry->actor_id ?? 'system' }}</td>
                        <td class="font-mono text-xs break-all">{{ $entry->context ? json_encode($entry->context) : '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Nothing recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $entries->links() }}</div>
</x-layout>
