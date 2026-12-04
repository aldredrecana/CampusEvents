<x-app-layout>
    <x-slot name="header">
        <h2>Edit Event</h2>
    </x-slot>
    <div class="mx-auto max-w-2xl px-4 py-8 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('events.update', $event) }}">
            @method('PUT')
            @include('events._form')
        </form>
    </div>
</x-app-layout>
