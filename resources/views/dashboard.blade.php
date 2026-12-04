<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold">Magandang araw, {{ Str::before($user->name, ' ') }}!</h2>
        <p class="text-sm text-gray-500">{{ now()->format('l, F j, Y') }}</p>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">

        {{-- Next event: the first thing people need --}}
        @php $next = $upcoming->first(); @endphp
        @if ($next)
            <div class="relative overflow-hidden rounded-2xl text-white shadow-lg">
                <x-campus-photo />
                <div class="relative flex flex-col gap-5 p-6 sm:flex-row sm:items-end sm:justify-between sm:p-8">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-widest text-gold-300">
                            {{ now()->between($next->starts_at, $next->ends_at) ? 'Happening now' : 'Next event' }}
                        </div>
                        <div class="mt-1 font-display text-2xl font-bold sm:text-3xl">{{ $next->title }}</div>
                        <div class="mt-1 text-sm text-maroon-100">
                            {{ $next->venue }} &middot; {{ $next->starts_at->format('D, M d · h:i A') }}
                        </div>
                        <div class="text-xs text-maroon-200">{{ $next->starts_at->diffForHumans() }}</div>
                    </div>

                    @if ($user->role === 'student')
                        <a href="{{ route('my-qr') }}"
                            class="shrink-0 rounded-lg bg-gold-400 px-6 py-3 text-center font-semibold text-maroon-900 shadow hover:bg-gold-300">
                            Show my QR
                        </a>
                    @else
                        <a href="{{ route('events.scan', $next) }}"
                            class="shrink-0 rounded-lg bg-gold-400 px-6 py-3 text-center font-semibold text-maroon-900 shadow hover:bg-gold-300">
                            Open scanner
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Stat cards --}}
        <div
            class="{{ count($stats) > 3 ? 'grid-cols-2 md:grid-cols-4' : 'grid-cols-1 sm:grid-cols-3' }} grid gap-3 sm:gap-4">
            @foreach ($stats as $label => $value)
                <x-stat :label="$label" :value="$value" />
            @endforeach
        </div>

        {{-- Quick actions --}}
        <div class="flex flex-wrap gap-3">
            @if ($user->role === 'student')
                <a href="{{ route('my-qr') }}"
                    class="rounded-lg bg-maroon-700 px-5 py-3 font-semibold text-white hover:bg-maroon-800">Show my
                    QR</a>
                <a href="{{ route('my-attendance') }}"
                    class="rounded-lg bg-gold-400 px-5 py-3 font-semibold text-maroon-900 hover:bg-gold-300">My
                    attendance</a>
            @else
                <a href="{{ route('events.create') }}"
                    class="rounded-lg bg-maroon-700 px-5 py-3 font-semibold text-white hover:bg-maroon-800">+ New
                    event</a>
                <a href="{{ route('events.index') }}"
                    class="rounded-lg bg-gold-400 px-5 py-3 font-semibold text-maroon-900 hover:bg-gold-300">All
                    events</a>
            @endif
        </div>

        {{-- Gate staff assignments --}}
        @if ($staffEvents->isNotEmpty())
            <div class="rounded-lg border border-gold-300 bg-gold-50 p-4">
                <h3 class="mb-2 font-semibold text-maroon-800">You are gate staff for</h3>
                <ul class="divide-y divide-gold-200">
                    @foreach ($staffEvents as $e)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <div>
                                <div class="font-medium">{{ $e->title }}</div>
                                <div class="text-xs text-gray-600">{{ $e->venue }} &middot;
                                    {{ $e->starts_at->format('M d, h:i A') }}</div>
                            </div>
                            <a href="{{ route('events.scan', $e) }}"
                                class="shrink-0 rounded bg-maroon-700 px-3 py-1.5 text-sm text-white">Scan</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Upcoming events --}}
        <div class="rounded-xl border border-maroon-100 bg-white shadow-sm">
            <h3 class="border-b border-maroon-100 px-4 py-3 font-semibold text-maroon-800">Upcoming events</h3>
            <ul class="divide-y">
                @forelse ($upcoming as $e)
                    @php $live = now()->between($e->starts_at, $e->ends_at); @endphp
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-12 rounded bg-maroon-700 py-1 text-center text-white">
                                <div class="text-xs uppercase">{{ $e->starts_at->format('M') }}</div>
                                <div class="text-lg font-bold leading-none">{{ $e->starts_at->format('d') }}</div>
                            </div>
                            <div>
                                <div class="font-medium">
                                    {{ $e->title }}
                                    @if ($live)
                                        <x-status-badge status="live" class="ms-1" />
                                    @endif
                                </div>
                                <div class="text-xs text-gray-500">{{ $e->venue }} &middot;
                                    {{ $e->starts_at->format('h:i A') }} - {{ $e->ends_at->format('h:i A') }}</div>
                            </div>
                        </div>
                        @if ($user->role !== 'student')
                            <div class="flex items-center gap-3 text-sm">
                                <span class="text-gray-500">{{ $e->checked_in_count }} checked in</span>
                                <a href="{{ route('events.scan', $e) }}" class="font-semibold text-maroon-700">Scan</a>
                                <a href="{{ route('events.attendees', $e) }}"
                                    class="font-semibold text-maroon-700">Attendees</a>
                            </div>
                        @endif
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-gray-500">No upcoming events.</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-app-layout>
