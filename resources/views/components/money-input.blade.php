@props(['label' => 'Nominal', 'name' => 'amount', 'value' => '', 'error' => null])
<div>
    <label for="{{ $name }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="text"
        inputmode="decimal"
        autocomplete="off"
        value="{{ $value }}"
        {{ $attributes->merge(['class' => 'mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none focus:ring-1 focus:ring-emerald-600']) }}
    >
    @if ($error)
        <p class="mt-1 text-xs text-red-600">{{ $error }}</p>
    @endif
</div>
