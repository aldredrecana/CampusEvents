<x-app-layout>
    <x-slot name="header">
        <h2>Attendance history</h2>
        <p class="mt-1 text-sm text-gray-500">Every check-in, in one place.</p>
    </x-slot>

    @php
        // Final status of each missed event: excused (approved), pending, or absent
        $missedStatus = fn($e) => match ($excuses->get($e->id)?->status) {
            'approved' => 'excused',
            'pending' => 'pending',
            default => 'absent',
        };

        $excusedCount = $missed->filter(fn($e) => $missedStatus($e) === 'excused')->count();
        $missedCount = $missed->count() - $excusedCount;
        $total = $present + $late + $missed->count() - $excusedCount; // excused events don't count against you
        $rate = $total ? round((($present + $late) / $total) * 100) : 0;

        // One list: attended + missed, newest first
        $rows = $attended
            ->map(
                fn($a) => ['event' => $a->event, 'time' => $a->checked_in_at->format('g:i A'), 'status' => $a->status],
            )
            ->concat($missed->map(fn($e) => ['event' => $e, 'time' => null, 'status' => $missedStatus($e)]))
            ->sortByDesc(fn($r) => $r['event']->starts_at);
    @endphp

    <div class="mx-auto max-w-6xl space-y-4 px-4 sm:px-6 lg:px-8" x-data="{ filter: 'all', excuseUrl: '', excuseTitle: '' }">

        @if (session('success'))
            <x-alert>{{ session('success') }}</x-alert>
        @endif
        @error('reason')
            <x-alert type="error">{{ $message }}</x-alert>
        @enderror

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-xl border border-green-200 bg-green-50 p-3 text-center">
                        <div class="text-2xl font-bold text-green-700">{{ $present }}</div>
                        <div class="text-xs font-medium text-green-800">On time</div>
                    </div>
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-center">
                        <div class="text-2xl font-bold text-amber-600">{{ $late }}</div>
                        <div class="text-xs font-medium text-amber-800">Late</div>
                    </div>
                    <div class="rounded-xl border border-sky-200 bg-sky-50 p-3 text-center">
                        <div class="text-2xl font-bold text-sky-700">{{ $excusedCount }}</div>
                        <div class="text-xs font-medium text-sky-800">Excused</div>
                    </div>
                    <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-center">
                        <div class="text-2xl font-bold text-red-700">{{ $missedCount }}</div>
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
                        attended.
                        Excused events are not counted.</div>
                </div>
            </div>

            <div class="lg:col-span-2">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-semibold text-gray-900">This semester</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach (['all' => 'All', 'present' => 'On time', 'late' => 'Late', 'excused' => 'Excused', 'absent' => 'Missed'] as $key => $label)
                            <button type="button" @click="filter = '{{ $key }}'"
                                :class="filter === '{{ $key }}' ? 'border-maroon-700 bg-maroon-700 text-white' :
                                    'border-gray-200 bg-white text-gray-700 hover:bg-gray-50'"
                                class="rounded-full border px-3 py-1 text-sm font-semibold transition">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                <ul class="space-y-2">
                    @forelse ($rows as $r)
                        @php
                            $event = $r['event'];
                            $excuse = $excuses->get($event->id);
                            // "Missed" filter also shows events whose excuse is pending
                            $group = $r['status'] === 'pending' ? 'absent' : $r['status'];
                        @endphp
                        <li x-show="filter === 'all' || filter === '{{ $group }}'"
                            class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                            <div class="flex items-center justify-between gap-4">
                                <a href="{{ $event->trashed() ? '#' : route('events.show', $event) }}" class="min-w-0">
                                    <div class="truncate font-semibold text-gray-900 hover:text-maroon-700">
                                        {{ $event->title }}</div>
                                    <div class="text-xs text-gray-500">{{ $event->starts_at->format('M j, Y') }}</div>
                                    <x-status-badge :status="$r['status']" class="mt-2" />
                                </a>
                                <div class="shrink-0 text-right text-sm text-gray-500">
                                    {{ $r['time'] ?? 'Not scanned' }}
                                    @if ($r['status'] === 'absent' && !$excuse && !$event->trashed())
                                        <button type="button"
                                            @click="excuseUrl = '{{ route('events.excuse.store', $event) }}'; excuseTitle = @js($event->title); $dispatch('open-modal', 'excuse')"
                                            class="mt-2 block rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-semibold text-maroon-700 hover:bg-maroon-50">
                                            Explain absence</button>
                                    @endif
                                </div>
                            </div>
                            @if ($excuse)
                                <div class="mt-3 rounded-lg bg-gray-50 p-3 text-xs text-gray-600">
                                    <span class="font-semibold text-gray-800">Your excuse:</span> {{ $excuse->reason }}
                                    @if ($excuse->status === 'rejected')
                                        <div class="mt-1 font-semibold text-red-700">Not
                                            accepted{{ $excuse->review_note ? ': ' . $excuse->review_note : '.' }}
                                        </div>
                                    @elseif ($excuse->status === 'approved' && $excuse->review_note)
                                        <div class="mt-1 text-sky-800">Note: {{ $excuse->review_note }}</div>
                                    @endif
                                </div>
                            @endif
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

        {{-- One dialog for every "Explain absence" button --}}
        <x-modal name="excuse" maxWidth="md" focusable>
            <form method="POST" :action="excuseUrl" class="p-6">
                @csrf
                <h2 class="text-xl font-bold text-gray-900">Explain your absence</h2>
                <p class="mt-1 text-sm text-gray-600" x-text="excuseTitle"></p>
                <label for="reason" class="mt-4 block text-sm font-medium text-gray-700">Reason (10 to 500
                    characters)</label>
                <textarea id="reason" name="reason" rows="4" required minlength="10" maxlength="500"
                    placeholder="e.g. I was sick and have a medical certificate."
                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-maroon-600 focus:ring-maroon-600"></textarea>
                <p class="mt-2 text-xs text-gray-500">The organizer will approve or reject it. You can only send one per
                    event.</p>
                <div class="mt-6 flex justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                    <x-primary-button>Send excuse</x-primary-button>
                </div>
            </form>
        </x-modal>
    </div>
</x-app-layout>
