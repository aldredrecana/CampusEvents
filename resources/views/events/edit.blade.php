<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('events.index') }}"
            class="mb-3 inline-flex items-center gap-1.5 text-sm font-semibold text-maroon-700 hover:underline">
            <x-icon name="back" class="h-4 w-4" /> Back to events
        </a>
        <h2>Edit {{ $event->title }}</h2>
        <p class="mt-1 text-sm text-gray-500">Update the details. Attendance records stay the same.</p>
    </x-slot>
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('events.update', $event) }}">
            @method('PUT')
            @include('events._form')
        </form>
    </div>
</x-app-layout>
