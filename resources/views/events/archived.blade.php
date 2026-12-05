<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('events.index') }}"
            class="mb-3 inline-flex items-center gap-1.5 text-sm font-semibold text-maroon-700 hover:underline">
            <x-icon name="back" class="h-4 w-4" /> Back to events
        </a>
        <h2>Archived events</h2>
        <p class="mt-1 text-sm text-gray-500">Hidden from students. Attendance records are kept, and you can restore any
            event.</p>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-4 px-4 sm:px-6 lg:px-8">
        @if (session('success'))
            <x-alert>{{ session('success') }}</x-alert>
        @endif

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <ul class="divide-y divide-gray-100">
                @forelse ($events as $event)
                    <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <div class="font-semibold text-gray-900">{{ $event->title }}</div>
                            <div class="mt-0.5 text-xs text-gray-500">
                                {{ $event->starts_at->format('M j, Y · g:i A') }} &middot; {{ $event->venue }}
                                &middot; Archived {{ $event->deleted_at->diffForHumans() }}
                            </div>
                        </div>
                        <form method="POST" action="{{ route('events.restore', $event) }}">
                            @csrf
                            @method('PATCH')
                            <button
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                                <x-icon name="history" class="h-4 w-4" /> Restore
                            </button>
                        </form>
                    </li>
                @empty
                    <li class="flex flex-col items-center px-5 py-12 text-center text-sm text-gray-500">
                        <x-icon name="archive" class="h-10 w-10 text-gray-300" />
                        <span class="mt-3">No archived events.</span>
                    </li>
                @endforelse
            </ul>
        </div>

        <div>{{ $events->links() }}</div>
    </div>
</x-app-layout>
