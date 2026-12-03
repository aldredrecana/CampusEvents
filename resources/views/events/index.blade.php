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

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success'))
            <div class="mb-4 rounded-md border border-green-200 bg-green-50 p-3 text-green-800">
                {{ session('success') }}</div>
        @endif

        <div class="overflow-x-auto rounded-lg border border-maroon-100 bg-white shadow-sm">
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
                                    <span
                                        class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">Ended</span>
                                @elseif ($event->starts_at->isFuture())
                                    <span
                                        class="rounded-full bg-gold-100 px-2.5 py-0.5 text-xs font-medium text-gold-800">Upcoming</span>
                                @else
                                    <span
                                        class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">Happening
                                        now</span>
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
                                        <form method="POST" action="{{ route('events.destroy', $event) }}"
                                            onsubmit="return confirm('Archive this event? Attendance records are kept.')">
                                            @csrf @method('DELETE')
                                            <button
                                                class="text-xs font-medium text-red-700 hover:underline">Archive</button>
                                        </form>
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

        <div class="mt-4">{{ $events->links() }}</div>
    </div>
</x-app-layout>