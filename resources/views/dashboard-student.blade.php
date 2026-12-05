<x-app-layout>
    <x-slot name="header">
        <p class="text-sm text-gray-500">{{ now()->format('l, F j') }}</p>
        <h2>Hello, {{ Str::before($user->name, ' ') }} 👋</h2>
        <p class="mt-1 text-sm text-gray-500">Ready to make today count?</p>
    </x-slot>

    <div class="mx-auto grid max-w-6xl gap-6 px-4 sm:px-6 lg:grid-cols-3 lg:px-8">

        <div class="space-y-6">
            {{-- Campus pass --}}
            <div class="rounded-2xl bg-maroon-700 p-5 text-white shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="rounded-lg bg-white/10 p-2"><x-icon name="qr" class="h-6 w-6 text-gold-300" /></span>
                    <div>
                        <div class="font-semibold">Your campus pass</div>
                        <div class="text-sm text-maroon-100">One QR. Every event.</div>
                    </div>
                </div>
                <a href="{{ route('my-qr') }}"
                    class="mt-4 block rounded-lg bg-white py-2.5 text-center font-semibold text-maroon-700 hover:bg-maroon-50">Show
                    My QR</a>
            </div>

            {{-- My attendance --}}
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-gray-900">My attendance</h3>
                    <a href="{{ route('my-attendance') }}"
                        class="text-sm font-semibold text-maroon-700 hover:underline">History</a>
                </div>
                @if ($summary['rate'] === null)
                    <p class="mt-2 text-sm text-gray-500">No finished events yet. Your attendance rate will show here
                        after your first event.</p>
                @else
                    <div class="mt-2 text-4xl font-bold tracking-tight text-maroon-700">{{ $summary['rate'] }}%</div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-100">
                        <div class="h-full rounded-full bg-maroon-700" style="width: {{ $summary['rate'] }}%"></div>
                    </div>
                @endif
                <div class="mt-4 grid grid-cols-4 gap-2 text-center">
                    @foreach ([['On time', $summary['on_time'], 'text-green-700'], ['Late', $summary['late'], 'text-amber-600'], ['Excused', $summary['excused'], 'text-sky-700'], ['Missed', $summary['missed'], 'text-red-700']] as [$label, $value, $color])
                        <div class="rounded-lg bg-gray-50 py-2">
                            <div class="text-lg font-bold {{ $color }}">{{ $value }}</div>
                            <div class="text-[11px] font-medium text-gray-500">{{ $label }}</div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Gate duty --}}
            @if ($staffEvents->isNotEmpty())
                <div class="rounded-2xl border border-gold-200 bg-gold-50 p-5">
                    <div class="font-semibold text-gray-900">You're on check-in duty</div>
                    <p class="text-sm text-gray-600">Scan each student's personal QR. We'll take care of the attendance
                        sheet.</p>
                    <ul class="mt-3 space-y-2">
                        @foreach ($staffEvents as $e)
                            <li class="rounded-xl bg-white p-3">
                                <div class="text-sm font-semibold text-gray-900">{{ $e->title }}</div>
                                <div class="text-xs text-gray-500">{{ $e->starts_at->format('M j, g:i A') }} &middot;
                                    Late after {{ $e->lateAfter()->format('g:i A') }}</div>
                                @if ($e->isScanOpen())
                                    <a href="{{ route('events.scan', $e) }}"
                                        class="mt-2 block rounded-lg bg-maroon-700 py-2 text-center text-sm font-semibold text-white">Start
                                        scanning</a>
                                @else
                                    <div class="mt-2 text-xs font-medium text-gray-500">Opens at
                                        {{ $e->opensAt()->format('M j, g:i A') }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        {{-- Upcoming events --}}
        <div class="lg:col-span-2">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="font-semibold text-gray-900">Upcoming events</h3>
                <span
                    class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600">{{ $upcoming->count() }}
                    {{ Str::plural('event', $upcoming->count()) }}</span>
            </div>
            <div class="space-y-3">
                @forelse ($upcoming as $e)
                    <a href="{{ route('events.show', $e) }}"
                        class="block rounded-xl border border-gray-200 bg-white p-4 shadow-sm transition hover:border-maroon-200 hover:shadow">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-xs font-bold uppercase tracking-wide text-maroon-700">
                                    {{ $e->starts_at->isToday() ? 'Today' : $e->starts_at->format('D, M j') }}
                                </div>
                                <div class="mt-1 font-semibold text-gray-900">{{ $e->title }}</div>
                            </div>
                            @if ($checkedInIds->contains($e->id))
                                <span
                                    class="inline-flex items-center gap-1 rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-semibold text-green-700 ring-1 ring-inset ring-green-600/20">&check;
                                    You're checked in</span>
                            @elseif ($e->statusKey() === 'live')
                                <x-status-badge status="live" />
                            @endif
                        </div>
                        <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-gray-500">
                            <span class="flex items-center gap-1.5"><x-icon name="calendar" class="h-4 w-4" />
                                {{ $e->starts_at->format('g:i A') }} - {{ $e->ends_at->format('g:i A') }}</span>
                            <span class="flex items-center gap-1.5"><x-icon name="pin" class="h-4 w-4" />
                                {{ $e->venue }}</span>
                            <span class="flex items-center gap-1.5"><x-icon name="history" class="h-4 w-4" /> Late after
                                {{ $e->lateAfter()->format('g:i A') }}</span>
                        </div>
                    </a>
                @empty
                    <div
                        class="rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center text-sm text-gray-500">
                        No upcoming events for your section yet.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
