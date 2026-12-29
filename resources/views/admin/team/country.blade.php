<x-layout :title="'Emergency details for '.$country->name">
    <p class="text-sm"><a href="{{ route('admin.team.index') }}">Team and safety</a></p>
    <h1>Emergency details for {{ $country->name }}</h1>
    <p class="mt-2 max-w-2xl text-sm text-muted">Confirm each one before relying on it, and have a lawyer confirm the legal duty and retention period.</p>
    <form method="POST" action="{{ route('admin.team.country.update', $country) }}" class="card mt-6 space-y-4">
        @csrf @method('PUT')
        @foreach (\App\Domain\Safety\Models\CountrySafety::FIELDS as $field => $label)
            <x-field :name="$field" :label="$label" :value="$safety?->{$field}" maxlength="500" />
        @endforeach
        <button class="btn">Save</button>
    </form>
</x-layout>
