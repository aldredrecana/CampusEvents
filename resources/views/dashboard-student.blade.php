<x-app-layout>
    <x-slot name="header">
        <p class="mb-1 text-sm font-semibold uppercase tracking-wider text-gold-700">{{ now()->format('l, F j') }}</p>
        <h2>Hello, {{ Str::before($user->name, ' ') }} 👋</h2>
        <p class="mt-4 text-sm text-gray-500">Ready to make today count?</p>
    </x-slot>

    <div class="mx-auto grid max-w-6xl gap-6 px-4 sm:px-6 lg:grid-cols-3 lg:px-8">

        <div class="space-y-6">
            {{-- Campus pass --}}
            <div
                class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-maroon-700 via-maroon-800 to-maroon-950 p-6 text-white shadow-xl shadow-maroon-900/25">
                <svg class="pointer-events-none absolute -right-10 -top-12 h-44 w-44 rotate-12 text-gold-400/30"
                    aria-hidden="true">
                    <use href="#app-blob" />
                </svg>
                <svg class="pointer-events-none absolute -bottom-16 -left-10 h-40 w-40 -rotate-12 text-white/10"
                    aria-hidden="true">
                    <use href="#app-blob" />
                </svg>
                <div class="relative flex items-center gap-3">
                    <span class="rounded-2xl bg-gold-400 p-2.5 text-maroon-900"><x-icon name="qr"
                            class="h-6 w-6" /></span>
                    <div>
                        <div class="font-heading text-lg font-bold">Your campus pass</div>
                        <div class="text-sm text-maroon-100">One QR. Every event.</div>
                    </div>
                </div>
                <a href="{{ route('my-qr') }}"
                    class="relative mt-5 block rounded-xl bg-gold-400 py-3 text-center font-bold text-maroon-900 shadow-lg shadow-black/20 transition hover:bg-gold-300">Show
                    My QR</a>
            </div>

            {{-- My attendance --}}
            <div class="app-card p-6">
                <div class="flex items-center justify-between">
                    <h3 class="font-heading text-lg font-bold text-maroon-800">My attendance</h3>
                    <a href="{{ route('my-attendance') }}"
                        class="text-sm font-bold text-maroon-700 hover:underline">History</a>
                </div>
                @if ($summary['rate'] === null)
                    <p class="mt-2 text-sm text-gray-500">No finished events yet. Your attendance rate will show here
                        after your first event.</p>
                @else
                    <div class="mt-3 font-heading text-5xl font-extrabold tracking-tight text-maroon-700">
                        {{ $summary['rate'] }}%</div>
                    <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-maroon-100">
                        <div class="h-full rounded-full bg-gradient-to-r from-maroon-700 to-gold-400"
                            style="width: {{ $summary['rate'] }}%"></div>
                    </div>
                @endif
                <div class="mt-5 grid grid-cols-4 gap-2 text-center">
                    @foreach ([['On time', $summary['on_time'], 'text-green-700'], ['Late', $summary['late'], 'text-amber-600'], ['Excused', $summary['excused'], 'text-sky-700'], ['Missed', $summary['missed'], 'text-red-700']] as [$label, $value, $color])
                        <div class="rounded-2xl bg-gold-50 py-2.5 ring-1 ring-inset ring-gold-200">
                            <div class="font-heading text-xl font-bold {{ $color }}">{{ $value }}</div>
                            <div class="text-[11px] font-semibold text-gray-500">{{ $label }}</div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Gate duty --}}
            @if ($staffEvents->isNotEmpty())
                <div class="rounded-3xl border border-gold-300 bg-gradient-to-br from-gold-50 to-white p-5">
                    <div class="font-heading text-lg font-bold text-maroon-800">You're on check-in duty</div>
                    <p class="mt-1 text-sm text-gray-600">Scan each student's personal QR. We'll take care of the
                        attendance sheet.</p>
                    <ul class="mt-3 space-y-2">
                        @foreach ($staffEvents as $e)
                            <li class="rounded-2xl bg-white p-3 shadow-sm ring-1 ring-gold-200">
                                <div class="text-sm font-bold text-gray-900">{{ $e->title }}</div>
                                <div class="text-xs text-gray-500">{{ $e->starts_at->format('M j, g:i A') }} &middot;
                                    Late after {{ $e->lateAfter()->format('g:i A') }}</div>
                                @if ($e->isScanOpen())
                                    <a href="{{ route('events.scan', $e) }}"
                                        class="mt-2 block rounded-xl bg-maroon-700 py-2 text-center text-sm font-bold text-white transition hover:bg-maroon-800">Start
                                        scanning</a>
                                @else
                                    <div class="mt-2 text-xs font-semibold text-gray-500">Opens at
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
            <div class="mb-4 flex items-center justify-between">
                <h3 class="font-heading text-xl font-bold text-maroon-800">Upcoming events</h3>
                <span
                    class="rounded-full bg-gold-100 px-3 py-1 text-xs font-bold text-maroon-800 ring-1 ring-gold-300">{{ $upcoming->count() }}
                    {{ Str::plural('event', $upcoming->count()) }}</span>
            </div>
            <div class="space-y-4">
                @forelse ($upcoming as $e)
                    <a href="{{ route('events.show', $e) }}"
                        class="app-card group relative block overflow-hidden p-5 pl-7 transition duration-200 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-maroon-900/10">
                        <span
                            class="absolute inset-y-0 left-0 w-1.5 bg-gradient-to-b from-gold-400 to-maroon-700"></span>
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-xs font-extrabold uppercase tracking-widest text-maroon-700">
                                    {{ $e->starts_at->isToday() ? 'Today' : $e->starts_at->format('D, M j') }}
                                </div>
                                <div
                                    class="mt-1 font-heading text-xl font-bold text-gray-900 transition group-hover:text-maroon-700">
                                    {{ $e->title }}</div>
                            </div>
                            @if ($checkedInIds->contains($e->id))
                                <span
                                    class="inline-flex items-center gap-1 rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-semibold text-green-700 ring-1 ring-inset ring-green-600/20">&check;
                                    You're checked in</span>
                            @elseif ($e->statusKey() === 'live')
                                <x-status-badge status="live" />
                            @endif
                        </div>
                        <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1.5 text-sm text-gray-600">
                            <span class="flex items-center gap-1.5"><x-icon name="calendar"
                                    class="h-4 w-4 text-maroon-700" />
                                {{ $e->starts_at->format('g:i A') }} - {{ $e->ends_at->format('g:i A') }}</span>
                            <span class="flex items-center gap-1.5"><x-icon name="pin"
                                    class="h-4 w-4 text-maroon-700" />
                                {{ $e->venue }}</span>
                            <span class="flex items-center gap-1.5"><x-icon name="history"
                                    class="h-4 w-4 text-maroon-700" /> Late after
                                {{ $e->lateAfter()->format('g:i A') }}</span>
                        </div>
                    </a>
                @empty
                    <div
                        class="rounded-3xl border-2 border-dashed border-gold-300 bg-white/70 p-10 text-center text-sm text-gray-500">
                        No upcoming events for your section yet.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>