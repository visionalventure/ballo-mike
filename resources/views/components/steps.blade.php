@props(['current', 'steps'])
<div class="mt-5">
    <p class="text-sm">Step {{ $current }} of {{ count($steps) }}</p>
    <ol class="mt-2 grid grid-cols-3 gap-1" aria-label="Steps">
        @foreach ($steps as $i => $step)
            <li @if ($i + 1 === $current) aria-current="step" @endif
                class="border-t-2 pt-3 text-xs sm:text-sm {{ $i + 1 <= $current ? 'border-accent' : 'border-line' }} {{ $i + 1 === $current ? 'font-semibold' : 'text-muted' }}">
                <span class="mr-1 inline-flex size-6 items-center justify-center rounded-full {{ $i + 1 === $current ? 'bg-accent text-white' : 'border border-field' }}">{{ $i + 1 }}</span>
                {{ $step }}
            </li>
        @endforeach
    </ol>
</div>
