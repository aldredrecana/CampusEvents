@props(['status'])
@php
    $map = [
        'present' => ['On time', 'bg-green-100 text-green-800 ring-green-600/20'],
        'late' => ['Late', 'bg-amber-100 text-amber-800 ring-amber-600/20'],
        'absent' => ['Missed', 'bg-red-100 text-red-800 ring-red-600/20'],
        'excused' => ['Excused', 'bg-sky-100 text-sky-800 ring-sky-600/20'],
        'pending' => ['Excuse pending', 'bg-gray-100 text-gray-700 ring-gray-500/20'],
        'live' => ['Live now', 'bg-green-600 text-white ring-green-700'],
        'upcoming' => ['Upcoming', 'bg-gold-100 text-gold-800 ring-gold-600/20'],
        'ended' => ['Ended', 'bg-gray-100 text-gray-700 ring-gray-500/20'],
    ];
    [$label, $cls] = $map[$status] ?? [ucfirst($status), 'bg-gray-100 text-gray-700 ring-gray-500/20'];
@endphp
<span
    {{ $attributes->merge(['class' => "inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset $cls"]) }}>
    @if ($status === 'live')
        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-white"></span>
    @endif
    {{ $label }}
</span>
