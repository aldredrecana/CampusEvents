@php
    $canManage = $event->canBeManagedBy(auth()->user());
    $ended = $event->ends_at->isPast();
    $rate = $expected ? min(100, round((($present + $late) / $expected) * 100)) : 0;
@endphp
<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('events.show', $event) }}"
            class="mb-3 inline-flex items-center gap-1.5 text-sm font-semibold text-maroon-700 hover:underline">
            <x-icon name="back" class="h-4 w-4" /> Event details
        </a>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2>{{ $event->title }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ $event->starts_at->format('F j, Y · g:i A') }} &middot;
                    {{ $event->venue }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('events.scan', $event) }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <x-icon name="scan" class="h-4 w-4" /> Open scanner
                </a>
                @if ($canManage)
                    <a href="{{ route('events.report', $event) }}" target="_blank"
                        class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        <x-icon name="report" class="h-4 w-4" /> Print report
                    </a>
                    <a href="{{ route('events.export', $event) }}"
                        class="inline-flex items-center gap-2 rounded-lg bg-maroon-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-maroon-800">
                        <x-icon name="download" class="h-4 w-4" /> Export CSV
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-5 px-4 sm:px-6 lg:px-8" x-data="{ q: '', show: 'all', undoUrl: '', undoName: '' }">

        @if (session('success'))
            <x-alert>{{ session('success') }}</x-alert>
        @endif
        @error('reason')
            <x-alert type="error">{{ $message }}</x-alert>
        @enderror

        {{-- Totals --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="text-sm font-medium text-gray-500">Expected students</div>
                <div class="mt-1 text-3xl font-bold text-gray-900">{{ $expected }}</div>
            </div>
            <div class="rounded-xl border border-green-200 bg-green-50 p-4">
                <div class="text-sm font-medium text-green-800">On time</div>
                <div class="mt-1 text-3xl font-bold text-green-700">{{ $present }}</div>
            </div>
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                <div class="text-sm font-medium text-amber-800">Late</div>
                <div class="mt-1 text-3xl font-bold text-amber-600">{{ $late }}</div>
            </div>
            <div class="rounded-xl border border-red-200 bg-red-50 p-4">
                <div class="text-sm font-medium text-red-800">{{ $ended ? 'Absent' : 'Not yet in' }}</div>
                <div class="mt-1 text-3xl font-bold text-red-700">{{ $absent }}</div>
                @if ($excused)
                    <div class="text-xs font-medium text-sky-700">+ {{ $excused }} excused</div>
                @endif
            </div>
        </div>

        {{-- Turnout bar: green = on time, amber = late --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between text-sm">
                <span class="font-semibold text-gray-900">Turnout {{ $rate }}%</span>
                <span class="text-gray-500">{{ $present + $late }} of {{ $expected }} checked in</span>
            </div>
            <div class="mt-2 flex h-2.5 overflow-hidden rounded-full bg-gray-100">
                <div class="h-full bg-green-600" style="width: {{ $expected ? ($present / $expected) * 100 : 0 }}%">
                </div>
                <div class="h-full bg-amber-500" style="width: {{ $expected ? ($late / $expected) * 100 : 0 }}%"></div>
            </div>
        </div>

        {{-- Student attendance table --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 p-4">
                <h3 class="font-semibold text-gray-900">Student attendance</h3>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative">
                        <x-icon name="search"
                            class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input type="search" x-model="q" placeholder="Search name or number"
                            class="w-56 rounded-lg border-gray-200 bg-gray-50 pl-9 text-sm focus:border-maroon-600 focus:ring-maroon-600">
                    </div>
                    <select x-model="show"
                        class="rounded-lg border-gray-200 bg-gray-50 text-sm focus:border-maroon-600 focus:ring-maroon-600">
                        <option value="all">All statuses</option>
                        <option value="present">On time</option>
                        <option value="late">Late</option>
                    </select>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead
                        class="border-b border-gray-200 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Student name</th>
                            <th class="px-4 py-3">Student number</th>
                            <th class="px-4 py-3">Program</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Scan time</th>
                            @if ($event->requires_checkout)
                                <th class="px-4 py-3">Check-out</th>
                            @endif
                            <th class="px-4 py-3">Source</th>
                            @if ($canManage)
                                <th class="px-4 py-3"></th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($attendances as $a)
                            <tr class="hover:bg-gray-50"
                                data-search="{{ strtolower($a->user->name . ' ' . $a->user->student_number) }}"
                                x-show="(!q || $el.dataset.search.includes(q.toLowerCase())) && (show === 'all' || show === '{{ $a->status }}')">
                                <td class="px-4 py-3 font-semibold text-gray-900">{{ $a->user->name }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-gray-600">
                                    {{ $a->user->student_number ?? '-' }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $a->user->course }}
                                    {{ $a->user->year_level }}-{{ $a->user->section }}</td>
                                <td class="px-4 py-3"><x-status-badge :status="$a->status" /></td>
                                <td class="px-4 py-3 text-gray-700">{{ $a->checked_in_at?->format('g:i A') ?? '-' }}
                                </td>
                                @if ($event->requires_checkout)
                                    <td class="px-4 py-3 text-gray-700">
                                        {{ $a->checked_out_at?->format('g:i A') ?? '-' }}</td>
                                @endif
                                <td class="px-4 py-3 text-xs text-gray-500">
                                    {{ strtoupper($a->source) }}@if ($a->scanner)
                                        &middot; {{ $a->scanner->name }}
                                    @endif
                                    @if ($a->note)
                                        <div>{{ $a->note }}</div>
                                    @endif
                                </td>
                                @if ($canManage)
                                    <td class="px-4 py-3 text-right">
                                        <button type="button"
                                            @click="undoUrl = '{{ route('events.attendances.destroy', [$event, $a]) }}'; undoName = @js($a->user->name); $dispatch('open-modal', 'undo-checkin')"
                                            class="text-xs font-semibold text-red-700 hover:underline">Undo</button>
                                    </td>
                                @endif
                            </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-10 text-center text-gray-500">No check-ins yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid gap-5 lg:grid-cols-2">
                {{-- Manual check-in --}}
                <form method="POST" action="{{ route('events.manual', $event) }}"
                    class="space-y-3 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    @csrf
                    <h3 class="font-semibold text-gray-900">Manual check-in</h3>
                    <p class="text-sm text-gray-500">For a student whose phone died or won't scan.</p>
                    <div>
                        <x-input-label for="student_number" value="Student number" />
                        <x-text-input id="student_number" name="student_number" class="mt-1 block w-full"
                            placeholder="{{ config('campus.student_number_example') }}" :value="old('student_number')" required />
                        <x-input-error :messages="$errors->get('student_number')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="note" value="Reason (required)" />
                        <x-text-input id="note" name="note" class="mt-1 block w-full"
                            placeholder="e.g. Phone battery died" :value="old('note')" required />
                        <x-input-error :messages="$errors->get('note')" class="mt-1" />
                    </div>
                    <x-primary-button>Check in manually</x-primary-button>
                </form>

                {{-- Not checked in --}}
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-gray-900">{{ $ended ? 'Absent' : 'Not checked in yet' }}
                        <span class="text-gray-400">({{ $absentees->count() }})</span>
                    </h3>
                    <ul class="mt-3 max-h-72 divide-y divide-gray-100 overflow-y-auto text-sm">
                        @forelse ($absentees as $s)
                            <li class="flex items-center justify-between gap-3 py-2">
                                <span class="font-medium text-gray-900">{{ $s->name }}
                                    @if ($excusedIds->contains($s->id))
                                        <x-status-badge status="excused" class="ms-1" />
                                    @endif
                                </span>
                                <span class="text-xs text-gray-500">{{ $s->student_number ?? '-' }} &middot;
                                    {{ $s->course }}
                                    {{ $s->year_level }}-{{ $s->section }}</span>
                            </li>
                        @empty
                            <li class="py-2 text-gray-500">Everyone expected has checked in.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            @if ($canManage && $excuses->isNotEmpty())
                <div id="excuses" class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-gray-900">Excuse requests
                        <span class="text-gray-400">({{ $excuses->where('status', 'pending')->count() }} waiting)</span>
                    </h3>
                    <ul class="mt-3 divide-y divide-gray-100">
                        @foreach ($excuses as $x)
                            <li class="py-3">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="font-semibold text-gray-900">{{ $x->user->name }}
                                            <span class="font-normal text-gray-500">&middot;
                                                {{ $x->user->student_number }}</span>
                                        </div>
                                        <p class="mt-1 text-sm text-gray-600">{{ $x->reason }}</p>
                                        <div class="mt-1 text-xs text-gray-400">Sent {{ $x->created_at->diffForHumans() }}
                                            @if ($x->reviewer)
                                                &middot; {{ ucfirst($x->status) }} by
                                                {{ $x->reviewer->name }}{{ $x->review_note ? ': ' . $x->review_note : '' }}
                                            @endif
                                        </div>
                                    </div>
                                    @if ($x->status === 'pending')
                                        <form method="POST" action="{{ route('events.excuse.review', [$event, $x]) }}"
                                            class="flex flex-wrap items-center gap-2" x-data="{ note: '' }">
                                            @csrf
                                            @method('PATCH')
                                            <input type="text" name="review_note" x-model="note" maxlength="255"
                                                placeholder="Note (optional)"
                                                class="w-40 rounded-lg border-gray-200 bg-gray-50 text-sm focus:border-maroon-600 focus:ring-maroon-600">
                                            <button name="decision" value="approved"
                                                class="rounded-lg bg-green-600 px-3 py-2 text-xs font-semibold text-white hover:bg-green-700">Approve</button>
                                            <button name="decision" value="rejected"
                                                class="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-700 hover:bg-red-50">Reject</button>
                                        </form>
                                    @else
                                        <x-status-badge :status="$x->status === 'approved' ? 'excused' : 'absent'" />
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div
                class="flex flex-wrap justify-between gap-2 rounded-xl border border-gold-200 bg-gold-50 px-4 py-3 text-sm">
                <span class="font-semibold text-maroon-800">Late cutoff: {{ $event->lateAfter()->format('g:i A') }}</span>
                <span class="text-gray-600">Check-in opened {{ $event->opensAt()->format('g:i A') }} &middot; Turnout
                    {{ $rate }}%</span>
            </div>

            @if ($canManage)
                <x-modal name="undo-checkin" maxWidth="md" focusable>
                    <form method="POST" :action="undoUrl" class="p-6">
                        @csrf
                        @method('DELETE')
                        <h2 class="text-xl font-bold text-gray-900">Remove this check-in?</h2>
                        <p class="mt-2 text-sm text-gray-600">
                            <span class="font-semibold text-gray-900" x-text="undoName"></span> will be marked as not
                            checked
                            in. The reason is saved in the log.
                        </p>
                        <label for="reason" class="mt-4 block text-sm font-medium text-gray-700">Reason
                            (required)</label>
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
        </div>
    </x-app-layout>
