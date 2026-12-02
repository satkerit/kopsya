@props(['value' => null])

<input
    type="checkbox"
    @if ($value !== null) value="{{ $value }}" @endif
    {{ $attributes->merge(['class' => 'table-check']) }}
/>
