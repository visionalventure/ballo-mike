@props(['name', 'label', 'type' => 'text', 'value' => null, 'bag' => 'default'])
@php($invalid = $errors->getBag($bag)->has($name))
<div>
    <label class="label" for="{{ $name }}">{{ $label }}</label>
    <input class="input" id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
        {{ $attributes }}>
    @if ($invalid)<p id="{{ $name }}-error" class="mt-1 text-sm text-danger">{{ $errors->getBag($bag)->first($name) }}</p>@endif
</div>
