@php $manager = in_array(auth()->user()->role, ['admin', 'organizer']); @endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2>{{ $manager ? 'Bring campus together.' : 'Events for you.' }}</h2>
                <p class="mt-4 text-sm text-gray-500">
                    {{ $manager ? 'Plan events and manage attendance in one place.' : 'Seminars, assemblies and activities you are expected to attend.' }}
                </p>
            </div>
            @if ($manager)
                <div class="flex items-center gap-3">
                    <a href="{{ route('events.archived') }}"
                        class="inline-flex items-center gap-2 rounded-xl border-2 border-maroon-200 bg-white px-4 py-2.5 text-sm font-bold text-maroon-800 transition hover:bg-maroon-50">
                        <x-icon name="archive" class="h-4 w-4" /> Archived
                    </a>
                    <a href="{{ route('events.create') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-maroon-700 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-maroon-900/25 transition hover:bg-maroon-800">
                        <x-icon name="plus" class="h-4 w-4" /> Create event
                    </a>
                </div>
            @endif
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-4 px-4 sm:px-6 lg:px-8" x-data="{ archiveUrl: '', archiveTitle: '' }">
        @if (session('success'))
            <x-alert>{{ session('success') }}</x-alert>
        @endif

        <div class="app-card overflow-hidden">
            {{-- Search --}}
            <form method="GET"
                class="flex flex-wrap items-center gap-3 border-b border-maroon-100 bg-gradient-to-r from-maroon-50/70 to-gold-50 p-4">
                <div class="relative min-w-0 flex-1">
                    <x-icon name="search"
                        class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-maroon-400" />
                    <input type="search" name="q" value="{{ $search }}"
                        placeholder="Search events or venues"
                        class="w-full rounded-xl border-maroon-200 bg-white pl-10 text-sm focus:border-maroon-700 focus:ring-gold-400">
                </div>
                <span
                    class="rounded-full bg-white px-3 py-1 text-xs font-bold text-maroon-800 ring-1 ring-gold-300">{{ $events->total() }}
                    {{ Str::plural('event', $events->total()) }}</span>
            </form>

            @if ($events->isEmpty())
                <div class="p-12 text-center text-sm text-gray-500">
                    @if ($search !== '')
                        No events match "{{ $search }}". <a href="{{ route('events.index') }}"
                            class="font-bold text-maroon-700 hover:underline">Clear search</a>
                    @else
                        No events yet.
                        @if ($manager)
                            <a href="{{ route('events.create') }}"
                                class="font-bold text-maroon-700 hover:underline">Create the
                                first one.</a>
                        @endif
                    @endif
                </div>
            @else
                {{-- Computers: table --}}
                <table class="hidden min-w-full text-sm md:table">
                    <thead
                        class="border-b border-maroon-100 bg-maroon-50/50 text-left text-xs font-extrabold uppercase tracking-widest text-maroon-800">
                        <tr>
                            <th class="px-5 py-3.5">Event title</th>
                            <th class="px-5 py-3.5">Date &amp; time</th>
                            <th class="px-5 py-3.5">Venue</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-maroon-50">
                        @foreach ($events as $event)
                            <tr class="transition hover:bg-gold-50">
                                <td class="px-5 py-4">
                                    <a href="{{ route('events.show', $event) }}"
                                        class="font-heading text-base font-bold text-gray-900 hover:text-maroon-700">{{ $event->title }}</a>
                                    <div class="text-xs text-gray-500">by {{ $event->creator?->name ?? 'Unknown' }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-gray-700">
                                    <div class="font-semibold">{{ $event->starts_at->format('M j, Y') }}</div>
                                    <div class="text-xs text-gray-500">{{ $event->starts_at->format('g:i A') }} -
                                        {{ $event->ends_at->format($event->starts_at->isSameDay($event->ends_at) ? 'g:i A' : 'M j, g:i A') }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-gray-700">{{ $event->venue }}</td>
                                <td class="px-5 py-4"><x-status-badge :status="$event->statusKey()" /></td>
                                <td class="px-5 py-4">
                                    @include('events._actions')
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{-- Phones: cards --}}
                <ul class="divide-y divide-maroon-50 md:hidden">
                    @foreach ($events as $event)
                        <li class="p-4">
                            <div class="flex items-start justify-between gap-3">
                                <a href="{{ route('events.show', $event) }}" class="min-w-0">
                                    <div class="font-heading text-lg font-bold text-gray-900">{{ $event->title }}</div>
                                    <div class="mt-0.5 text-xs text-gray-500">
                                        {{ $event->starts_at->format('M j, g:i A') }}
                                        &middot; {{ $event->venue }}</div>
                                </a>
                                <x-status-badge :status="$event->statusKey()" />
                            </div>
                            <div class="mt-3">@include('events._actions')</div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div>{{ $events->links() }}</div>

        {{-- One dialog shared by every Archive button --}}
        @if ($manager)
            <x-modal name="archive-event" maxWidth="md">
                <form method="POST" :action="archiveUrl" class="p-6">
                    @csrf
                    @method('DELETE')
                    <span class="rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-bold uppercase text-red-700">Archive
                        event</span>
                    <h2 class="mt-3 text-xl font-bold text-gray-900">Archive <span x-text="archiveTitle"></span>?</h2>
                    <p class="mt-2 text-sm text-gray-600">It moves to Archived. Attendance records are kept, and you can
                        restore it anytime.</p>
                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">Keep event</x-secondary-button>
                        <x-danger-button>Archive event</x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-app-layout>