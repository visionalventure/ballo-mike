<x-layout title="Countries">
    <p class="text-sm"><a href="{{ route('admin.dashboard') }}">Admin</a></p>
    <h1>Countries</h1>

    <div class="card mt-6 overflow-x-auto" tabindex="0" role="region" aria-label="Countries">
        <table class="table">
            <thead><tr><th scope="col">Country</th><th scope="col">Code</th><th scope="col">Currency</th><th scope="col">Legal status</th><th scope="col">State</th><th scope="col">Categories</th></tr></thead>
            <tbody>
                @forelse ($countries as $country)
                    <tr>
                        <td><a href="{{ route('admin.countries.show', $country) }}">{{ $country->name }}</a></td>
                        <td>{{ $country->iso_code }}</td>
                        <td>{{ $country->currency_code }}</td>
                        <td>{{ ucfirst($country->rule->legal_status) }}</td>
                        <td><span class="badge {{ $country->rule->enabled ? 'badge-on' : '' }}">{{ $country->rule->enabled ? 'Enabled' : 'Disabled' }}</span></td>
                        <td>{{ $country->categories_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">No countries entered yet. Add the first one below.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <section class="card mt-6 max-w-md" aria-labelledby="add">
        <h2 id="add">Add a country</h2>
        <form method="POST" action="{{ route('admin.countries.store') }}" class="mt-4 space-y-3">
            @csrf
            <x-field name="name" label="Name" required maxlength="100" />
            <x-field name="iso_code" label="ISO country code (2 letters)" required maxlength="2" />
            <x-field name="currency_code" label="ISO currency code (3 letters)" required maxlength="3" />
            <x-field name="dial_code" label="Telephone code, digits only (optional)" maxlength="4" inputmode="numeric" />
            <button class="btn">Add country</button>
        </form>
    </section>
</x-layout>
