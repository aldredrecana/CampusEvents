<x-app-layout>
    <x-slot name="header">
        <h2>Attendance history</h2>
        <p class="mt-1 text-sm text-gray-500">Every check-in, in one place.</p>
    </x-slot>

    @php
        $total = $present + $late + $missed->count();
        $rate = $total ? round((($present + $late) / $total) * 100) : 0;

        // One list: attended + missed, newest first
        $rows = $attended
            ->map(
                fn($a) => [
                    'event' => $a->event,
                    'time' => $a->checked_in_at->format('g:i A'),
                    'status' => $a->status,
                ],
            )
            ->concat($missed->map(fn($e) => ['event' => $e, 'time' => null, 'status' => 'absent']))
            ->sortByDesc(fn($r) => $r['event']->starts_at);
    @endphp

    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8" x-data="{ filter: 'all' }">
        <div class="grid gap-6 lg:grid-cols-3">

            <div class="space-y-4">
                <div class="grid grid-cols-3 gap-3">
                    <div class="rounded-xl border border-green-200 bg-green-50 p-3 text-center">
                        <div class="text-2xl font-bold text-green-700">{{ $present }}</div>
                        <div class="text-xs font-medium text-green-800">On time</div>
                    </div>
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-center">
                        <div class="text-2xl font-bold text-amber-600">{{ $late }}</div>
                        <div class="text-xs font-medium text-amber-800">Late</div>
                    </div>
                    <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-center">
                        <div class="text-2xl font-bold text-red-700">{{ $missed->count() }}</div>
                        <div class="text-xs font-medium text-red-800">Missed</div>
                    </div>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="text-sm font-medium text-gray-500">Attendance rate</div>
                    <div class="text-4xl font-bold tracking-tight text-maroon-700">{{ $rate }}%</div>
                    <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-gray-100">
                        <div class="h-full rounded-full bg-maroon-700" style="width: {{ $rate }}%"></div>
                    </div>
                    <div class="mt-2 text-xs text-gray-500">{{ $present + $late }} of {{ $total }} events
                        attended</div>
                </div>
            </div>

            <div class="lg:col-span-2">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-semibold text-gray-900">This semester</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach (['all' => 'All', 'present' => 'On time', 'late' => 'Late', 'absent' => 'Missed'] as $key => $label)
                            <button type="button" @click="filter = '{{ $key }}'"
                                :class="filter === '{{ $key }}'
                                    ?
                                    'border-maroon-700 bg-maroon-700 text-white' :
                                    'border-gray-200 bg-white text-gray-700 hover:bg-gray-50'"
                                class="rounded-full border px-3 py-1 text-sm font-semibold transition">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <ul class="space-y-2">
                    @forelse ($rows as $r)
                        <li x-show="filter === 'all' || filter === '{{ $r['status'] }}'">
                            <a href="{{ $r['event']->trashed() ? '#' : route('events.show', $r['event']) }}"
                                class="flex items-center justify-between gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm hover:border-maroon-200">
                                <div class="min-w-0">
                                    <div class="truncate font-semibold text-gray-900">{{ $r['event']->title }}</div>
                                    <div class="text-xs text-gray-500">{{ $r['event']->starts_at->format('M j, Y') }}
                                    </div>
                                    <x-status-badge :status="$r['status']" class="mt-2" />
                                </div>
                                <div class="shrink-0 text-right text-sm text-gray-500">
                                    {{ $r['time'] ?? 'Not scanned' }}</div>
                            </a>
                        </li>
                    @empty
                        <li
                            class="rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center text-sm text-gray-500">
                            No events yet. Your attendance will show up here after your first event.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
