<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2>A pulse on campus.</h2>
                <p class="mt-1 text-sm text-gray-500">Welcome back, {{ Str::before($user->name, ' ') }}. Here's how
                    your events are doing.</p>
            </div>
            <a href="{{ route('events.create') }}"
                class="inline-flex items-center gap-2 rounded-lg bg-maroon-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-maroon-800">
                <x-icon name="plus" class="h-4 w-4" /> Create event
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">

        {{-- Stat tiles --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
            @foreach ([['Total events', $stats['events'], $stats['upcoming'] . ' upcoming', 'calendar'], ['Total check-ins', number_format($stats['checkIns']), 'Across all your events', 'group'], ['On-time rate', $stats['onTimeRate'] . '%', 'Of all check-ins', 'check'], ['Late rate', $stats['lateRate'] . '%', 'Checked in after the cutoff', 'history']] as [$label, $value, $hint, $icon])
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-sm font-medium text-gray-500">{{ $label }}</span>
                        <x-icon :name="$icon" class="h-5 w-5 text-maroon-700" />
                    </div>
                    <div class="mt-2 text-3xl font-bold tracking-tight text-gray-900">{{ $value }}</div>
                    <div class="mt-1 text-xs text-gray-500">{{ $hint }}</div>
                </div>
            @endforeach
        </div>

        <div class="grid gap-6 lg:grid-cols-3">

            {{-- Attendance per event (plain CSS bars, no chart library) --}}
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-2">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="font-semibold text-gray-900">Attendance per event</h3>
                        <p class="text-sm text-gray-500">Check-ins for your latest events</p>
                    </div>
                    <div class="flex items-center gap-3 text-xs font-medium text-gray-600">
                        <span class="flex items-center gap-1.5"><span
                                class="h-2.5 w-2.5 rounded-sm bg-maroon-700"></span>On time</span>
                        <span class="flex items-center gap-1.5"><span
                                class="h-2.5 w-2.5 rounded-sm bg-gold-400"></span>Late</span>
                    </div>
                </div>

                @php $max = max(1, $chart->max(fn ($e) => $e->on_time_count + $e->late_count) ?? 0); @endphp
                @if ($chart->isEmpty())
                    <div class="flex h-56 items-center justify-center text-sm text-gray-500">
                        No events have started yet. The chart fills in after your first event.
                    </div>
                @else
                    <div class="mt-6 flex h-56 items-end gap-3 border-b border-gray-200 sm:gap-5">
                        @foreach ($chart as $e)
                            @php $sum = $e->on_time_count + $e->late_count; @endphp
                            <a href="{{ route('events.attendees', $e) }}"
                                class="group flex h-full flex-1 flex-col items-center justify-end"
                                title="{{ $e->title }}: {{ $e->on_time_count }} on time, {{ $e->late_count }} late">
                                <span class="mb-1 text-xs font-semibold text-maroon-700">{{ $sum }}</span>
                                <div class="flex w-full max-w-[56px] flex-col overflow-hidden rounded-t-md transition group-hover:opacity-80"
                                    style="height: {{ max(2, ($sum / $max) * 100) }}%">
                                    <div class="bg-gold-400"
                                        style="height: {{ $sum ? ($e->late_count / $sum) * 100 : 0 }}%"></div>
                                    <div class="flex-1 bg-maroon-700"></div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                    <div class="mt-2 flex gap-3 sm:gap-5">
                        @foreach ($chart as $e)
                            <div class="flex-1 truncate text-center text-xs text-gray-500">
                                {{ Str::limit($e->title, 14) }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="mt-4 text-right">
                    <a href="{{ route('events.index') }}"
                        class="text-sm font-semibold text-maroon-700 hover:underline">View all
                        events &rarr;</a>
                </div>
            </div>

            <div class="space-y-6">

                {{-- Excuses waiting for a decision --}}
                @if ($pendingExcuses->isNotEmpty())
                    <div class="rounded-xl border border-sky-200 bg-sky-50 p-5">
                        <h3 class="font-semibold text-gray-900">{{ $pendingExcuses->count() }} excuse
                            {{ Str::plural('request', $pendingExcuses->count()) }} waiting</h3>
                        <ul class="mt-2 space-y-2 text-sm">
                            @foreach ($pendingExcuses->take(4) as $x)
                                <li>
                                    <a href="{{ route('events.attendees', $x->event_id) }}#excuses"
                                        class="font-semibold text-sky-800 hover:underline">{{ $x->user->name }}</a>
                                    <span class="text-gray-600">&middot; {{ $x->event->title }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                {{-- Happening today --}}
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-gray-900">Happening today</h3>
                        <a href="{{ route('events.index') }}"
                            class="text-xs font-semibold text-maroon-700 hover:underline">All
                            events &rarr;</a>
                    </div>
                    <ul class="mt-3 divide-y divide-gray-100">
                        @forelse ($today as $e)
                            <li class="flex items-center justify-between gap-3 py-3">
                                <a href="{{ route('events.attendees', $e) }}" class="min-w-0">
                                    <div class="truncate text-sm font-semibold text-gray-900 hover:text-maroon-700">
                                        {{ $e->title }}</div>
                                    <div class="text-xs text-gray-500">{{ $e->starts_at->format('g:i A') }} &middot;
                                        {{ $e->venue }}
                                        &middot; {{ $e->checked_in_count }} in</div>
                                </a>
                                <x-status-badge :status="$e->statusKey()" />
                            </li>
                        @empty
                            <li class="py-3 text-sm text-gray-500">
                                Nothing today.
                                @if ($next)
                                    Next: <a href="{{ route('events.show', $next) }}"
                                        class="font-semibold text-maroon-700 hover:underline">{{ $next->title }}</a>,
                                    {{ $next->starts_at->format('M j') }}.
                                @endif
                            </li>
                        @endforelse
                    </ul>
                </div>

                <div class="rounded-xl bg-maroon-700 p-5 text-white shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-widest text-gold-300">Every check-in counts</div>
                    <div class="mt-2 text-xl font-bold">Goodbye, paper sheets.</div>
                    <p class="mt-1 text-sm text-maroon-100">Give your staff more time to welcome students, and less time
                        to
                        tally names.</p>
                </div>
            </div>
        </div>

        {{-- Gate duty (when an organizer is assigned to someone else's event) --}}
        @if ($staffEvents->isNotEmpty())
            <div class="rounded-xl border border-gold-200 bg-gold-50 p-5">
                <h3 class="font-semibold text-gray-900">You're on check-in duty</h3>
                <ul class="mt-2 divide-y divide-gold-200">
                    @foreach ($staffEvents as $e)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <div class="text-sm"><span class="font-medium">{{ $e->title }}</span> <span
                                    class="text-gray-600">&middot; {{ $e->starts_at->format('M j, g:i A') }}</span>
                            </div>
                            <a href="{{ route('events.scan', $e) }}"
                                class="rounded-lg bg-maroon-700 px-3 py-1.5 text-sm font-semibold text-white">Scan</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</x-app-layout>
