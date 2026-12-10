@props(['name', 'label', 'options', 'value' => null, 'hint' => null, 'showWhen' => null])
@php
    $current = old($name, is_bool($value) ? ($value ? '1' : '0') : $value);
@endphp
<fieldset class="space-y-2" @if ($showWhen) data-show-when="{{ $showWhen }}" @endif>
    <legend class="font-medium text-brand">{{ $label }}</legend>
    @if ($hint)
        <p class="text-sm text-muted">{{ $hint }}</p>
    @endif
    <div class="flex flex-wrap gap-2">
        @foreach ($options as $key => $text)
            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-line bg-white px-4 has-checked:border-brand has-checked:bg-cream">
                <input type="radio" name="{{ $name }}" value="{{ $key }}" @checked((string) $current === (string) $key) class="accent-brand">
                <span>{{ $text }}</span>
            </label>
        @endforeach
    </div>
    @error($name)
        <p class="text-sm text-red-700">{{ $message }}</p>
    @enderror
</fieldset>
