@php
    $me = auth()->user();
    $status = $event->statusKey();
    $checkedIn = $attendance && $attendance->checked_in_at;
@endphp
<x-app-layout>
    <div class="mx-auto max-w-3xl space-y-5 px-4 pt-6 sm:px-6 lg:px-8 lg:pt-8">
        <a href="{{ url()->previous() === url()->current() ? route('events.index') : url()->previous() }}"
            class="inline-flex items-center gap-1.5 text-sm font-semibold text-maroon-700 hover:underline">
            <x-icon name="back" class="h-4 w-4" /> Back
        </a>

        @if (session('success'))
            <x-alert>{{ session('success') }}</x-alert>
        @endif

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-center gap-2">
                <span
                    class="rounded-full bg-maroon-50 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wide text-maroon-700">
                    {{ $event->starts_at->isToday() ? 'Today' : $event->starts_at->format('M j') }}
                </span>
                <x-status-badge :status="$status" />
            </div>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-gray-900 sm:text-3xl">{{ $event->title }}</h1>
            @if ($event->description)
                <p class="mt-2 text-gray-600">{{ $event->description }}</p>
            @endif

            <dl class="mt-5 space-y-3 rounded-xl bg-gray-50 p-4 text-sm">
                <div class="flex items-center gap-3">
                    <x-icon name="calendar" class="h-5 w-5 text-maroon-700" />
                    <dd>{{ $event->starts_at->format('l, F j, Y') }} &middot; {{ $event->starts_at->format('g:i A') }} -
                        {{ $event->ends_at->format($event->starts_at->isSameDay($event->ends_at) ? 'g:i A' : 'M j, g:i A') }}
                    </dd>
                </div>
                <div class="flex items-center gap-3">
                    <x-icon name="pin" class="h-5 w-5 text-maroon-700" />
                    <dd>{{ $event->venue }}</dd>
                </div>
                <div class="flex items-center gap-3">
                    <x-icon name="user" class="h-5 w-5 text-maroon-700" />
                    <dd>Organized by {{ $event->creator?->name ?? 'Unknown' }}</dd>
                </div>
            </dl>

            {{-- Times calculated from the start time and grace minutes --}}
            <h2 class="mt-6 font-semibold text-gray-900">Attendance window</h2>
            <div class="mt-2 grid grid-cols-2 gap-3">
                <div class="rounded-xl border border-gray-200 p-4">
                    <div class="text-xs font-medium text-gray-500">Check-in starts</div>
                    <div class="mt-1 text-lg font-bold text-gray-900">{{ $event->opensAt()->format('g:i A') }}</div>
                </div>
                <div class="rounded-xl border border-gray-200 p-4">
                    <div class="text-xs font-medium text-gray-500">Late after</div>
                    <div class="mt-1 text-lg font-bold text-gray-900">{{ $event->lateAfter()->format('g:i A') }}</div>
                </div>
            </div>

            {{-- My status (students) --}}
            @if ($me->role === 'student')
                @if ($checkedIn)
                    <div class="mt-4 rounded-xl border border-green-200 bg-green-50 p-4">
                        <div class="font-semibold text-green-800">You're checked in</div>
                        <div class="mt-0.5 text-sm text-green-700">At {{ $attendance->checked_in_at->format('g:i A') }}
                            &middot; {{ $attendance->status === 'late' ? 'Late' : 'On time' }}</div>
                    </div>
                @elseif ($status === 'ended')
                    @if ($excuse?->status === 'approved')
                        <div class="mt-4 rounded-xl border border-sky-200 bg-sky-50 p-4">
                            <div class="font-semibold text-sky-800">Excused</div>
                            <div class="mt-0.5 text-sm text-sky-700">Your excuse was accepted, so this absence is not
                                counted.</div>
                        </div>
                    @else
                        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4">
                            <div class="font-semibold text-red-800">You were not checked in</div>
                            <div class="mt-0.5 text-sm text-red-700">This event has ended.</div>
                        </div>
                    @endif

                    {{-- Excuse: send one, or see what happened to it --}}
                    @if ($excuse)
                        <div class="mt-3 rounded-xl border border-gray-200 p-4 text-sm">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-gray-900">Your excuse</span>
                                <x-status-badge :status="['approved' => 'excused', 'pending' => 'pending', 'rejected' => 'absent'][
                                    $excuse->status
                                ]" />
                            </div>
                            <p class="mt-1 text-gray-600">{{ $excuse->reason }}</p>
                            @if ($excuse->status === 'rejected')
                                <p class="mt-1 font-semibold text-red-700">Not
                                    accepted{{ $excuse->review_note ? ': ' . $excuse->review_note : '.' }}</p>
                            @endif
                        </div>
                    @else
                        <form method="POST" action="{{ route('events.excuse.store', $event) }}"
                            class="mt-3 rounded-xl border border-gray-200 p-4">
                            @csrf
                            <label for="reason" class="text-sm font-semibold text-gray-900">Explain your
                                absence</label>
                            <textarea id="reason" name="reason" rows="3" required minlength="10" maxlength="500"
                                placeholder="e.g. I was sick and have a medical certificate."
                                class="mt-2 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-maroon-600 focus:ring-maroon-600">{{ old('reason') }}</textarea>
                            <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                            <div class="mt-3 flex justify-end"><x-primary-button>Send excuse</x-primary-button></div>
                        </form>
                    @endif
                @else
                    <div class="mt-4 rounded-xl border border-gold-200 bg-gold-50 p-4">
                        <div class="font-semibold text-gray-900">Not checked in yet</div>
                        <div class="mt-0.5 text-sm text-gray-600">Arrive before
                            {{ $event->lateAfter()->format('g:i A') }} to
                            be marked on time.</div>
                    </div>
                    <a href="{{ route('my-qr') }}"
                        class="mt-4 flex items-center justify-center gap-2 rounded-lg bg-maroon-700 py-3 font-semibold text-white hover:bg-maroon-800">
                        <x-icon name="qr" /> Show My QR
                    </a>
                @endif
            @endif

            {{-- Staff, organizers and admins --}}
            @if ($event->canBeScannedBy($me))
                <div class="mt-4 grid grid-cols-2 gap-3">
                    <a href="{{ route('events.scan', $event) }}"
                        class="flex items-center justify-center gap-2 rounded-lg bg-maroon-700 py-3 font-semibold text-white hover:bg-maroon-800">
                        <x-icon name="scan" /> Open scanner
                    </a>
                    <a href="{{ route('events.attendees', $event) }}"
                        class="flex items-center justify-center gap-2 rounded-lg border border-gray-200 py-3 font-semibold text-gray-700 hover:bg-gray-50">
                        <x-icon name="report" /> Attendance report
                    </a>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
