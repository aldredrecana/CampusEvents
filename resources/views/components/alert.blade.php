@props(['type' => 'success'])
@php
    $cls = [
        'success' => 'border-green-200 bg-green-50 text-green-800',
        'error' => 'border-red-200 bg-red-50 text-red-800',
        'info' => 'border-gold-300 bg-gold-50 text-maroon-900',
    ][$type];
@endphp
<div role="status" {{ $attributes->merge(['class' => "rounded-lg border p-3 text-sm $cls"]) }}>
    {{ $slot }}
</div>
