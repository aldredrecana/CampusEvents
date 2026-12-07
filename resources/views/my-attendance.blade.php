<x-app-layout>
    <x-slot name="header">
        <h2>Attendance history</h2>
        <p class="mt-4 text-sm text-gray-500">Every check-in, in one place.</p>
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

        // Colored stripe on the left of each row
        $stripes = [
            'present' => 'bg-green-500',
            'late' => 'bg-amber-500',
            'absent' => 'bg-red-500',
            'excused' => 'bg-sky-500',
            'pending' => 'bg-gray-400',
        ];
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
                    <div class="rounded-2xl border border-green-200 bg-green-50 p-4 text-center">
                        <div class="font-heading text-3xl font-bold text-green-700">{{ $present }}</div>
                        <div class="text-xs font-bold text-green-800">On time</div>
                    </div>
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-center">
                        <div class="font-heading text-3xl font-bold text-amber-600">{{ $late }}</div>
                        <div class="text-xs font-bold text-amber-800">Late</div>
                    </div>
                    <div class="rounded-2xl border border-sky-200 bg-sky-50 p-4 text-center">
                        <div class="font-heading text-3xl font-bold text-sky-700">{{ $excusedCount }}</div>
                        <div class="text-xs font-bold text-sky-800">Excused</div>
                    </div>
                    <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-center">
                        <div class="font-heading text-3xl font-bold text-red-700">{{ $missedCount }}</div>
                        <div class="text-xs font-bold text-red-800">Missed</div>
                    </div>
                </div>

                {{-- Attendance rate --}}
                <div
                    class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-maroon-700 via-maroon-800 to-maroon-950 p-6 text-white shadow-xl shadow-maroon-900/25">
                    <svg class="pointer-events-none absolute -right-10 -top-12 h-40 w-40 rotate-12 text-gold-400/30"
                        aria-hidden="true">
                        <use href="#app-blob" />
                    </svg>
                    <div class="relative">
                        <div class="text-xs font-extrabold uppercase tracking-widest text-gold-300">Attendance rate
                        </div>
                        <div class="mt-1 font-heading text-6xl font-extrabold tracking-tight">{{ $rate }}%</div>
                        <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-white/20">
                            <div class="h-full rounded-full bg-gold-400" style="width: {{ $rate }}%"></div>
                        </div>
                        <div class="mt-3 text-xs text-maroon-100">{{ $present + $late }} of {{ $total }} events
                            attended.
                            Excused events are not counted.</div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-2">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-heading text-xl font-bold text-maroon-800">This semester</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach (['all' => 'All', 'present' => 'On time', 'late' => 'Late', 'excused' => 'Excused', 'absent' => 'Missed'] as $key => $label)
                            <button type="button" @click="filter = '{{ $key }}'"
                                :class="filter === '{{ $key }}' ?
                                    'border-maroon-700 bg-maroon-700 text-white shadow-md shadow-maroon-900/20' :
                                    'border-maroon-200 bg-white text-maroon-800 hover:bg-maroon-50'"
                                class="rounded-full border px-3.5 py-1 text-sm font-bold transition">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                <ul class="space-y-3">
                    @forelse ($rows as $r)
                        @php
                            $event = $r['event'];
                            $excuse = $excuses->get($event->id);
                            // "Missed" filter also shows events whose excuse is pending
                            $group = $r['status'] === 'pending' ? 'absent' : $r['status'];
                        @endphp
                        <li x-show="filter === 'all' || filter === '{{ $group }}'"
                            class="app-card relative overflow-hidden rounded-2xl p-4 pl-6">
                            <span class="absolute inset-y-0 left-0 w-1.5 {{ $stripes[$r['status']] ?? 'bg-gray-300' }}"></span>
                            <div class="flex items-center justify-between gap-4">
                                <a href="{{ $event->trashed() ? '#' : route('events.show', $event) }}" class="min-w-0">
                                    <div
                                        class="truncate font-heading text-lg font-bold text-gray-900 hover:text-maroon-700">
                                        {{ $event->title }}</div>
                                    <div class="text-xs text-gray-500">{{ $event->starts_at->format('M j, Y') }}</div>
                                    <x-status-badge :status="$r['status']" class="mt-2" />
                                </a>
                                <div class="shrink-0 text-right text-sm font-medium text-gray-500">
                                    {{ $r['time'] ?? 'Not scanned' }}
                                    @if ($r['status'] === 'absent' && !$excuse && !$event->trashed())
                                        <button type="button"
                                            @click="excuseUrl = '{{ route('events.excuse.store', $event) }}'; excuseTitle = @js($event->title); $dispatch('open-modal', 'excuse')"
                                            class="mt-2 block rounded-xl border-2 border-gold-400 bg-gold-50 px-3 py-1.5 text-xs font-bold text-maroon-800 transition hover:bg-gold-100">
                                            Explain absence</button>
                                    @endif
                                </div>
                            </div>
                            @if ($excuse)
                                <div class="mt-3 rounded-xl border border-gold-200 bg-gold-50 p-3 text-xs text-gray-600">
                                    <span class="font-bold text-gray-800">Your excuse:</span> {{ $excuse->reason }}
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
                            class="rounded-3xl border-2 border-dashed border-gold-300 bg-white/70 p-10 text-center text-sm text-gray-500">
                            No events yet. Your attendance will show up here after your first event.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- One dialog for every "Explain absence" button --}}
        <x-modal name="excuse" maxWidth="md" focusable>
            <form method="POST" :action="excuseUrl" class="app-form p-6">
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