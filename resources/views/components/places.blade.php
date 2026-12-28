@props(['countries', 'country', 'regions', 'city' => null])
<aside aria-labelledby="places" class="order-last lg:order-first">
    <h2 id="places" class="text-base">Browse by place</h2>
    @if ($countries->count() > 1)
        <ul class="mt-2 flex flex-wrap gap-2">
            @foreach ($countries as $c)
                <li><a class="chip" href="{{ route('browse.country', strtolower($c->iso_code)) }}" @if ($country?->id === $c->id) aria-current="true" @endif>{{ $c->name }}</a></li>
            @endforeach
        </ul>
    @endif
    @if ($country)
        <label class="js-only mt-3 block"><span class="sr-only">Find a region or city</span>
            <input class="input" type="search" placeholder="Find a region or city" data-place-filter></label>
        <ul class="mt-2 divide-y divide-line">
            @foreach ($regions as $region)
                @continue($region->cities->isEmpty())
                <li data-place-group>
                    <details @if ($city?->region_id === $region->id) open @endif>
                        <summary class="flex min-h-11 cursor-pointer items-center justify-between text-sm font-medium">{{ $region->name }}<span aria-hidden="true" class="text-muted">▾</span></summary>
                        <ul class="pb-2 pl-3">
                            @foreach ($region->cities as $c)
                                <li data-place><a class="nav-link" href="{{ route('browse.city', [strtolower($country->iso_code), $c->slug]) }}" @if ($city?->id === $c->id) aria-current="page" @endif>{{ $c->name }}</a></li>
                            @endforeach
                        </ul>
                    </details>
                </li>
            @endforeach
        </ul>
    @endif
</aside>
