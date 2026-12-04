@props(['label', 'value', 'color' => 'maroon'])
@php
    [$text, $border] = [
        'maroon' => ['text-maroon-700', 'border-l-maroon-700'],
        'green' => ['text-green-700', 'border-l-green-600'],
        'amber' => ['text-amber-600', 'border-l-amber-500'],
        'red' => ['text-red-700', 'border-l-red-600'],
        'gray' => ['text-gray-800', 'border-l-gray-400'],
    ][$color];
@endphp
<div
    {{ $attributes->merge(['class' => "rounded-xl border border-l-4 border-maroon-100 $border bg-white p-4 shadow-sm"]) }}>
    <div class="text-3xl font-bold {{ $text }}">{{ $value }}</div>
    <div class="mt-1 text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $label }}</div>
</div>
