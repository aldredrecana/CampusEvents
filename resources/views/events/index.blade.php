<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold">Events</h2>
                <p class="text-sm text-gray-500">Seminars, assemblies and activities on campus.</p>
            </div>
            @if (in_array(auth()->user()->role, ['admin', 'organizer']))
                <div class="flex items-center gap-4">
                    <a href="{{ route('events.archived') }}"
                        class="text-sm font-medium text-maroon-700 hover:underline">Archived</a>
                    <a href="{{ route('events.create') }}"
                        class="rounded-md bg-maroon-700 px-4 py-2 text-sm font-semibold text-white hover:bg-maroon-800 focus:outline-none focus:ring-2 focus:ring-gold-400 focus:ring-offset-2">New
                        event</a>
                </div>
            @endif
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8" x-data="{ archiveUrl: '', archiveTitle: '' }"></div>
    @if (session('success'))
        <x-alert class="mb-4">{{ session('success') }}</x-alert>
    @endif

    <div class="overflow-x-auto rounded-xl border border-maroon-100 bg-white shadow-sm"></div>
    <table class="min-w-full text-sm">
        <thead class="bg-gray-50 text-left">
            <tr>
                <th class="p-3">Event</th>
                <th class="p-3">When</th>
                <th class="p-3">Status</th>
                <th class="p-3"></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($events as $event)
                <tr class="border-t border-maroon-100 align-top">
                    <td class="p-3">
                        <div class="font-semibold text-maroon-900">{{ $event->title }}</div>
                        <div class="text-xs text-gray-500">{{ $event->venue }}</div>
                    </td>
                    <td class="p-3 text-gray-700">
                        @if ($event->starts_at->isSameDay($event->ends_at))
                            <div>{{ $event->starts_at->format('M d, Y') }}</div>
                            <div class="text-xs text-gray-500">{{ $event->starts_at->format('h:i A') }} to
                                {{ $event->ends_at->format('h:i A') }}</div>
                        @else
                            <div>{{ $event->starts_at->format('M d, Y h:i A') }}</div>
                            <div class="text-xs text-gray-500">until {{ $event->ends_at->format('M d, Y h:i A') }}
                            </div>
                        @endif
                    </td>
                    <td class="p-3">
                        @if ($event->ends_at->isPast())
                            <x-status-badge status="ended" />
                        @elseif ($event->starts_at->isFuture())
                            <x-status-badge status="upcoming" />
                        @else
                            <x-status-badge status="live" />
                        @endif
                    </td>
                    <td class="p-3">
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                            @if ($event->canBeScannedBy(auth()->user()))
                                <a href="{{ route('events.scan', $event) }}"
                                    class="rounded-md bg-maroon-700 px-3 py-1 text-xs font-semibold text-white hover:bg-maroon-800">Scan</a>
                                <a href="{{ route('events.attendees', $event) }}"
                                    class="rounded-md border border-maroon-700 px-3 py-1 text-xs font-semibold text-maroon-700 hover:bg-maroon-50">Attendees</a>
                            @endif
                            @if ($event->canBeManagedBy(auth()->user()))
                                <a href="{{ route('events.staff', $event) }}"
                                    class="text-xs font-medium text-maroon-700 hover:underline">Staff</a>
                                <a href="{{ route('events.edit', $event) }}"
                                    class="text-xs font-medium text-maroon-700 hover:underline">Edit</a>
                                <button type="button"
                                    @click="archiveUrl = '{{ route('events.destroy', $event) }}'; archiveTitle = @js($event->title); $dispatch('open-modal', 'archive-event')"
                                    class="text-xs font-medium text-red-700 hover:underline">Archive</button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="p-8 text-center text-gray-500">
                        No events yet.
                        @if (in_array(auth()->user()->role, ['admin', 'organizer']))
                            <a href="{{ route('events.create') }}"
                                class="font-medium text-maroon-700 hover:underline">Create the first one.</a>
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>

    {{-- One dialog shared by every Archive button --}}
    <x-modal name="archive-event" maxWidth="md">
        <form method="POST" :action="archiveUrl" class="p-6">
            @csrf
            @method('DELETE')
            <h2 class="font-display text-xl font-semibold text-maroon-800">Archive this event?</h2>
            <p class="mt-2 text-sm text-gray-600">
                <span class="font-semibold text-gray-900" x-text="archiveTitle"></span> will move to Archived.
                Attendance records are kept, and you can still view them.
            </p>
            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                <x-danger-button>Archive event</x-danger-button>
            </div>
        </form>
    </x-modal>

    <div class="mt-4">{{ $events->links() }}</div>
    </div>
</x-app-layout>
