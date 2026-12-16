{{--
    Labelled textarea with hint and validation error, matching <x-storefront.text-field>.
    <x-admin.textarea name="description" label="Description" :value="old('description', $product->description)" rows="6" />
--}}
@props([
    'name',
    'label',
    'value' => null,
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
    <textarea
        {{ $attributes->except('id')->merge([
            'id' => $id,
            'name' => $name,
            'rows' => 4,
            'class' => 'field',
            'aria-invalid' => $hasError ? 'true' : null,
            'aria-describedby' => $describedBy ?: null,
        ]) }}
    >{{ $value }}</textarea>
    @if ($hint)
        <p id="{{ $id }}-hint" class="mt-1.5 text-xs text-muted">{{ $hint }}</p>
    @endif
    @error($errorKey)
        <p id="{{ $id }}-error" class="field-error">{{ $message }}</p>
    @enderror
</div>
