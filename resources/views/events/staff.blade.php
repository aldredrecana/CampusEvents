<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('events.show', $event) }}"
            class="mb-3 inline-flex items-center gap-1.5 text-sm font-semibold text-maroon-700 hover:underline">
            <x-icon name="back" class="h-4 w-4" /> Event details
        </a>
        <h2>Gate staff</h2>
        <p class="mt-1 text-sm text-gray-500">{{ $event->title }} &middot; People who can scan QR codes for this event.
        </p>
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-5 px-4 sm:px-6 lg:px-8" x-data="{ removeUrl: '', removeName: '' }">
        @if (session('success'))
            <x-alert>{{ session('success') }}</x-alert>
        @endif

        <form method="POST" action="{{ route('events.staff.store', $event) }}"
            class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            @csrf
            <x-input-label for="identifier" value="Add gate staff by email or student number" />
            <div class="mt-1 flex flex-col gap-3 sm:flex-row">
                <x-text-input id="identifier" name="identifier" class="block w-full" :value="old('identifier')"
                    placeholder="e.g. student1@demo.test or 2023-00101-CL-0" required />
                <x-primary-button class="shrink-0"><x-icon name="plus" class="h-4 w-4" /> Add
                    staff</x-primary-button>
            </div>
            <x-input-error :messages="$errors->get('identifier')" class="mt-2" />
            <p class="mt-2 text-xs text-gray-500">Staff can scan and check students in by hand. They cannot edit the
                event,
                undo check-ins, or export the list.</p>
        </form>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 px-5 py-3 font-semibold text-gray-900">
                Assigned staff <span class="text-gray-400">({{ $staff->count() }})</span>
            </div>
            <ul class="divide-y divide-gray-100">
                @forelse ($staff as $member)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-maroon-50 text-sm font-bold text-maroon-700">
                                {{ Str::upper(Str::substr($member->name, 0, 1)) }}
                            </span>
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-gray-900">{{ $member->name }}</div>
                                <div class="truncate text-xs text-gray-500">
                                    {{ $member->email }}{{ $member->student_number ? ' · ' . $member->student_number : '' }}
                                </div>
                            </div>
                        </div>
                        <button type="button"
                            @click="removeUrl = '{{ route('events.staff.destroy', [$event, $member]) }}'; removeName = @js($member->name); $dispatch('open-modal', 'remove-staff')"
                            class="text-xs font-semibold text-red-700 hover:underline">Remove</button>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-gray-500">No staff yet. Add a student officer or
                        co-organizer above so they can scan at the gate.</li>
                @endforelse
            </ul>
        </div>

        <x-modal name="remove-staff" maxWidth="md">
            <form method="POST" :action="removeUrl" class="p-6">
                @csrf
                @method('DELETE')
                <h2 class="text-xl font-bold text-gray-900">Remove <span x-text="removeName"></span>?</h2>
                <p class="mt-2 text-sm text-gray-600">They will no longer be able to scan for this event. Check-ins they
                    already recorded stay.</p>
                <div class="mt-6 flex justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                    <x-danger-button>Remove staff</x-danger-button>
                </div>
            </form>
        </x-modal>
    </div>
</x-app-layout>
