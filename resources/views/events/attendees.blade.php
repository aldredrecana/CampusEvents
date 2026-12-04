<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Attendees: {{ $event->title }}</h2>
    </x-slot>
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8" x-data="{ q: '', undoUrl: '', undoName: '' }"></div>

    @if (session('success'))
        <x-alert class="mb-4">{{ session('success') }}</x-alert>
    @endif

    @error('reason')
        <x-alert type="error" class="mb-4">{{ $message }}</x-alert>
    @enderror

    @if ($event->canBeManagedBy(auth()->user()))
        <div class="mb-4 text-right">
            <a href="{{ route('events.export', $event) }}"
                class="inline-flex items-center gap-2 rounded-lg border border-maroon-200 bg-white px-4 py-2.5 text-sm font-semibold text-maroon-800 shadow-sm hover:bg-maroon-50">&#8595;
                Download CSV</a>
        </div>
    @endif

    @php $rate = $expected ? min(100, round((($present + $late) / $expected) * 100)) : 0; @endphp
    <x-card class="mb-4 p-5">
        <div class="flex items-end justify-between gap-4">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Turnout</div>
                <div class="font-display text-4xl font-bold text-maroon-700">{{ $rate }}%</div>
            </div>
            <div class="text-right text-sm text-gray-500">{{ $present + $late }} of {{ $expected }} expected</div>
        </div>
        {{-- Green = on time, amber = late --}}
        <div class="mt-3 flex h-2.5 overflow-hidden rounded-full bg-maroon-100">
            <div class="h-full bg-green-600" style="width: {{ $expected ? ($present / $expected) * 100 : 0 }}%"></div>
            <div class="h-full bg-amber-500" style="width: {{ $expected ? ($late / $expected) * 100 : 0 }}%"></div>
        </div>
    </x-card>

    <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <x-stat label="Expected" :value="$expected" color="gray" />
        <x-stat label="On time" :value="$present" color="green" />
        <x-stat label="Late" :value="$late" color="amber" />
        <x-stat :label="$event->ends_at->isPast() ? 'Absent' : 'Not yet in'" :value="$absent" color="red" />
    </div>

    <form method="POST" action="{{ route('events.manual', $event) }}"
        class="mb-4 grid gap-3 rounded-xl border border-maroon-100 bg-white p-4 shadow-sm sm:grid-cols-3"></form>
    @csrf
    <div>
        <x-input-label for="student_number" value="Manual check-in: student number" />
        <x-text-input id="student_number" name="student_number" class="mt-1 block w-full" :value="old('student_number')" required />
        <x-input-error :messages="$errors->get('student_number')" class="mt-1" />
    </div>
    <div>
        <x-input-label for="note" value="Reason (required)" />
        <x-text-input id="note" name="note" class="mt-1 block w-full" placeholder="e.g. phone battery died"
            :value="old('note')" required />
        <x-input-error :messages="$errors->get('note')" class="mt-1" />
    </div>
    <div class="flex items-end"><x-primary-button>Add manually</x-primary-button></div>
    </form>

    <div class="mb-3">
        <input type="search" x-model="q" placeholder="Search name, student no. or section..."
            class="w-full rounded-lg border-maroon-200 shadow-sm focus:border-maroon-600 focus:ring-maroon-600 sm:max-w-sm">
    </div>

    <div class="overflow-x-auto rounded-xl border border-maroon-100 bg-white shadow-sm"></div>
    <table class="min-w-full text-sm">
        <thead class="bg-gray-50 text-left">
            <tr>
                <th class="p-3">Name</th>
                <th class="p-3">Student No.</th>
                <th class="p-3">Section</th>
                <th class="p-3">Check-in</th>
                <th class="p-3">Check-out</th>
                <th class="p-3">Status</th>
                <th class="p-3">Source</th>
                @if ($event->canBeManagedBy(auth()->user()))
                    <th class="p-3"></th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($attendances as $a)
                <tr class="border-t border-maroon-100"
                    data-search="{{ strtolower($a->user->name . ' ' . $a->user->student_number . ' ' . $a->user->course . ' ' . $a->user->year_level . '-' . $a->user->section) }}"
                    x-show="!q || $el.dataset.search.includes(q.toLowerCase())">
                    <td class="p-3 font-medium text-maroon-900">{{ $a->user->name }}</td>
                    <td class="p-3">{{ $a->user->student_number ?? '-' }}</td>
                    <td class="p-3">{{ $a->user->course }}
                        {{ $a->user->year_level }}-{{ $a->user->section }}</td>
                    <td class="p-3">{{ $a->checked_in_at?->format('h:i A') ?? '-' }}</td>
                    <td class="p-3">{{ $a->checked_out_at?->format('h:i A') ?? '-' }}</td>
                    <td class="p-3">
                        <x-status-badge :status="$a->status" />
                    </td>
                    <td class="p-3">
                        {{ strtoupper($a->source) }}
                        @if ($a->scanner)
                            <span class="text-gray-500">by {{ $a->scanner->name }}</span>
                        @endif
                        @if ($a->note)
                            <div class="text-xs text-gray-500">{{ $a->note }}</div>
                        @endif
                    </td>
                    @if ($event->canBeManagedBy(auth()->user()))
                        <td class="p-3 text-right">
                            <button type="button"
                                @click="undoUrl = '{{ route('events.attendances.destroy', [$event, $a]) }}'; undoName = @js($a->user->name); $dispatch('open-modal', 'undo-checkin')"
                                class="text-xs font-medium text-red-700 hover:underline">Undo</button>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="p-4 text-center text-gray-500">No attendance yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>

    @if ($event->canBeManagedBy(auth()->user()))
        <x-modal name="undo-checkin" maxWidth="md" focusable>
            <form method="POST" :action="undoUrl" class="p-6">
                @csrf
                @method('DELETE')
                <h2 class="font-display text-xl font-semibold text-maroon-800">Remove this check-in?</h2>
                <p class="mt-2 text-sm text-gray-600">
                    <span class="font-semibold text-gray-900" x-text="undoName"></span> will be marked as not checked
                    in. The reason is saved in the log.
                </p>
                <label for="reason" class="mt-4 block text-sm font-medium text-gray-700">Reason (required)</label>
                <textarea id="reason" name="reason" rows="2" required maxlength="255"
                    placeholder="e.g. Scanned the wrong student"
                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-maroon-600 focus:ring-maroon-600"></textarea>
                <div class="mt-6 flex justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                    <x-danger-button>Remove check-in</x-danger-button>
                </div>
            </form>
        </x-modal>
    @endif

    <details class="mt-4 rounded-xl border border-maroon-100 bg-white p-4 shadow-sm"></details>
    <summary class="cursor-pointer font-semibold">
        {{ $event->ends_at->isPast() ? 'Absent' : 'Not yet checked in' }} ({{ $absentees->count() }})
    </summary>
    <table class="mt-3 min-w-full text-sm">
        <thead class="bg-gray-50 text-left">
            <tr>
                <th class="p-2">Student No.</th>
                <th class="p-2">Name</th>
                <th class="p-2">Section</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($absentees as $s)
                <tr class="border-t">
                    <td class="p-2">{{ $s->student_number ?? '-' }}</td>
                    <td class="p-2">{{ $s->name }}</td>
                    <td class="p-2">{{ $s->course }} {{ $s->year_level }}-{{ $s->section }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="p-3 text-center text-gray-500">Everyone expected has checked in.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </details>
    </div>
</x-app-layout>
