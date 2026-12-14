@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])
<div>
    <label class="label" for="{{ $name }}">{{ $label }}</label>
    @php
        $description = trim(($hint ? $name.'-hint' : '').' '.($errors->has($name) ? $name.'-error' : ''));
        $attrs = $attributes->merge(['name' => $name, 'aria-describedby' => $description ?: null, 'aria-invalid' => $errors->has($name) ? 'true' : null]);
    @endphp
    @if ($type === 'password')
        <x-password :id="$name" :label="$label" :attributes="$attrs" />
    @else
        <input id="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" {{ $attrs->class(['field']) }}>
    @endif
    @if ($hint)<p class="hint" id="{{ $name }}-hint">{{ $hint }}</p>@endif
    <x-field-error :name="$name" />
</div>
