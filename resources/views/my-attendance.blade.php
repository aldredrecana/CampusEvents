<x-app-layout>
    <x-slot name="header">
        <h2>My Attendance</h2>
        <p class="text-sm text-gray-500">Every event you were expected to attend.</p>
    </x-slot>

    @php
        $total = $present + $late + $missed->count();
        $rate = $total ? round((($present + $late) / $total) * 100) : 0;

        // One list: attended + missed, newest first
        $rows = $attended
            ->map(
                fn($a) => [
                    'title' => $a->event->title,
                    'date' => $a->event->starts_at,
                    'time' => $a->checked_in_at->format('h:i A'),
                    'status' => $a->status,
                ],
            )
            ->concat(
                $missed->map(
                    fn($e) => [
                        'title' => $e->title,
                        'date' => $e->starts_at,
                        'time' => null,
                        'status' => 'absent',
                    ],
                ),
            )
            ->sortByDesc('date');
    @endphp

    <div class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6 lg:px-8" x-data="{ filter: 'all' }">

        {{-- Attendance rate --}}
        <x-card class="p-5">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Attendance rate</div>
                    <div class="font-display text-4xl font-bold text-maroon-700">{{ $rate }}%</div>
                </div>
                <div class="text-right text-sm text-gray-500">{{ $present + $late }} of {{ $total }} events</div>
            </div>
            <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-maroon-100">
                <div class="h-full rounded-full bg-maroon-700" style="width: {{ $rate }}%"></div>
            </div>
        </x-card>

        {{-- Counts --}}
        <div class="grid grid-cols-3 gap-3">
            <x-stat label="On time" :value="$present" color="green" />
            <x-stat label="Late" :value="$late" color="amber" />
            <x-stat label="Missed" :value="$missed->count()" color="red" />
        </div>

        {{-- Filter chips --}}
        <div class="flex flex-wrap gap-2">
            @foreach (['all' => 'All', 'present' => 'On time', 'late' => 'Late', 'absent' => 'Missed'] as $key => $label)
                <button type="button" @click="filter = '{{ $key }}'"
                    :class="filter === '{{ $key }}'
                        ?
                        'border-maroon-700 bg-maroon-700 text-white' :
                        'border-maroon-200 bg-white text-maroon-800 hover:bg-maroon-50'"
                    class="rounded-full border px-4 py-1.5 text-sm font-semibold transition">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- Event list (works on phone and desktop) --}}
        <ul class="space-y-2">
            @forelse ($rows as $r)
                <li x-show="filter === 'all' || filter === '{{ $r['status'] }}'"
                    class="flex items-center gap-4 rounded-xl border border-maroon-100 bg-white p-4 shadow-sm">
                    <div class="w-12 shrink-0 rounded-lg bg-maroon-50 py-1 text-center text-maroon-800">
                        <div class="text-xs font-semibold uppercase">{{ $r['date']->format('M') }}</div>
                        <div class="text-lg font-bold leading-none">{{ $r['date']->format('d') }}</div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="truncate font-semibold text-maroon-900">{{ $r['title'] }}</div>
                        <div class="text-xs text-gray-500">
                            {{ $r['time'] ? 'Checked in at ' . $r['time'] : 'You were not checked in' }}
                        </div>
                    </div>
                    <x-status-badge :status="$r['status']" />
                </li>
            @empty
                <li>
                    <x-card class="p-8 text-center text-gray-500">
                        No events yet. Your attendance will show up here after your first event.
                    </x-card>
                </li>
            @endforelse
        </ul>
    </div>
</x-app-layout>
