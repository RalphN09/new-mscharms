{{--
    Labelled input with its validation error, wired for screen readers.
    <x-storefront.text-field name="email" type="email" label="Email address" autocomplete="username" required />
    Extra attributes (required, autofocus, autocomplete, value…) are passed to the <input>.
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'hint' => null,
])

@php
    $id = $attributes->get('id', $name);
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $hasError = $errors->has($errorKey);
    $describedBy = collect([$hint ? "{$id}-hint" : null, $hasError ? "{$id}-error" : null])->filter()->implode(' ');
@endphp

<div>
    <label for="{{ $id }}" class="field-label">{{ $label }}</label>
    <input
        {{ $attributes->except('id')->merge([
            'id' => $id,
            'name' => $name,
            'type' => $type,
            'class' => 'field',
            'aria-invalid' => $hasError ? 'true' : null,
            'aria-describedby' => $describedBy ?: null,
        ]) }}
    >
    @if ($hint)
        <p id="{{ $id }}-hint" class="mt-1.5 text-xs text-muted">{{ $hint }}</p>
    @endif
    @error($errorKey)
        <p id="{{ $id }}-error" class="field-error">{{ $message }}</p>
    @enderror
</div>
