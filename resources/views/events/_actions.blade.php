{{-- Buttons for one event row. Used by events/index for both the table and the phone cards. --}}
<div class="flex flex-wrap items-center gap-x-3 gap-y-2">
    @if ($event->canBeScannedBy(auth()->user()))
        <a href="{{ route('events.scan', $event) }}"
            class="rounded-lg bg-maroon-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-maroon-800">Scan</a>
        <a href="{{ route('events.attendees', $event) }}"
            class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">Report</a>
    @else
        <a href="{{ route('events.show', $event) }}" class="text-xs font-semibold text-maroon-700 hover:underline">View
            details</a>
    @endif

    @if ($event->canBeManagedBy(auth()->user()))
        <a href="{{ route('events.edit', $event) }}"
            class="text-xs font-semibold text-maroon-700 hover:underline">Edit</a>
        <a href="{{ route('events.staff', $event) }}"
            class="text-xs font-semibold text-maroon-700 hover:underline">Staff</a>
        <button type="button"
            @click="archiveUrl = '{{ route('events.destroy', $event) }}'; archiveTitle = @js($event->title); $dispatch('open-modal', 'archive-event')"
            class="text-xs font-semibold text-red-700 hover:underline">Archive</button>
    @endif
</div>
