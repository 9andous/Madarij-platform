@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null, 'ltr' => false])
<div>
    <label for="{{ $name }}" class="block font-medium text-brand">{{ $label }}</label>
    @if ($hint)
        <p class="mt-1 text-sm text-muted">{{ $hint }}</p>
    @endif
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" @if ($ltr) dir="ltr" @endif
        {{ $attributes->merge(['class' => 'mt-2 block min-h-12 w-full rounded-xl border border-line bg-white px-4 focus:border-brand'.($ltr ? ' text-left' : '')]) }}
        @error($name) aria-invalid="true" @enderror>
    @error($name)
        <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
