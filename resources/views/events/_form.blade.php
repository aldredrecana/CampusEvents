@csrf
@php
    $pill =
        'inline-block select-none rounded-full border border-maroon-200 bg-white px-4 py-1.5 text-sm font-medium text-maroon-800 transition hover:bg-maroon-50 peer-checked:border-maroon-700 peer-checked:bg-maroon-700 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-gold-400 peer-focus-visible:ring-offset-1';
@endphp

<div class="space-y-5">

    {{-- 1. Details --}}
    <x-card class="p-5 sm:p-6">
        <h3 class="font-display text-lg font-semibold text-maroon-800">Details</h3>
        <p class="text-sm text-gray-500">What the event is and where it happens.</p>
        <div class="mt-4 space-y-4">
            <div>
                <x-input-label for="title" value="Title" />
                <x-text-input id="title" name="title" class="mt-1 block w-full"
                    placeholder="e.g. IT Week Opening Seminar" :value="old('title', $event->title ?? '')" required />
                <x-input-error :messages="$errors->get('title')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="venue" value="Venue" />
                <x-text-input id="venue" name="venue" class="mt-1 block w-full"
                    placeholder="e.g. PUP Calauan Gymnasium" :value="old('venue', $event->venue ?? '')" required />
                <x-input-error :messages="$errors->get('venue')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="description" value="Description (optional)" />
                <textarea id="description" name="description" rows="3"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-maroon-600 focus:ring-maroon-600">{{ old('description', $event->description ?? '') }}</textarea>
            </div>
        </div>
    </x-card>

    {{-- 2. Schedule --}}
    <x-card class="p-5 sm:p-6">
        <h3 class="font-display text-lg font-semibold text-maroon-800">Schedule</h3>
        <p class="text-sm text-gray-500">Scanning opens {{ config('campus.checkin_opens_minutes_before') }} minutes
            before
            the start time.</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="starts_at" value="Starts at" />
                <x-text-input id="starts_at" name="starts_at" type="datetime-local" class="mt-1 block w-full"
                    :value="old('starts_at', isset($event) ? $event->starts_at->format('Y-m-d\TH:i') : '')" required />
                <x-input-error :messages="$errors->get('starts_at')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="ends_at" value="Ends at" />
                <x-text-input id="ends_at" name="ends_at" type="datetime-local" class="mt-1 block w-full"
                    :value="old('ends_at', isset($event) ? $event->ends_at->format('Y-m-d\TH:i') : '')" required />
                <x-input-error :messages="$errors->get('ends_at')" class="mt-2" />
            </div>
        </div>
    </x-card>

    {{-- 3. Who must attend --}}
    <x-card class="p-5 sm:p-6">
        <h3 class="font-display text-lg font-semibold text-maroon-800">Who must attend</h3>
        <p class="text-sm text-gray-500">Leave a group empty to include everyone.</p>
        <div class="mt-4 space-y-5">
            <div>
                <x-input-label value="Courses" />
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach (config('campus.courses') as $course)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="target_courses[]" value="{{ $course }}"
                                class="peer sr-only" @checked(in_array($course, old('target_courses', $event->target_courses ?? [])))>
                            <span class="{{ $pill }}">{{ $course }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <x-input-label value="Year levels" />
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ([1, 2, 3, 4] as $y)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="target_year_levels[]" value="{{ $y }}"
                                class="peer sr-only" @checked(in_array($y, old('target_year_levels', $event->target_year_levels ?? [])))>
                            <span class="{{ $pill }}">Year {{ $y }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <x-input-label for="target_sections" value="Sections" />
                <x-text-input id="target_sections" name="target_sections" class="mt-1 block w-full"
                    placeholder="e.g. 1, 2 (blank = all sections)" :value="old(
                        'target_sections',
                        isset($event) ? implode(', ', $event->target_sections ?? []) : '',
                    )" />
            </div>
        </div>
    </x-card>

    {{-- 4. Rules --}}
    <x-card class="p-5 sm:p-6">
        <h3 class="font-display text-lg font-semibold text-maroon-800">Rules</h3>
        <div class="mt-4 space-y-5">
            <div class="sm:max-w-xs">
                <x-input-label for="grace_minutes" value="Mark as late after" />
                <div class="mt-1 flex items-center gap-2">
                    <x-text-input id="grace_minutes" name="grace_minutes" type="number" min="0"
                        class="block w-24" :value="old('grace_minutes', $event->grace_minutes ?? 15)" required />
                    <span class="text-sm text-gray-600">minutes past the start time</span>
                </div>
                <x-input-error :messages="$errors->get('grace_minutes')" class="mt-2" />
            </div>

            {{-- Toggle switch --}}
            <label class="flex cursor-pointer items-start gap-3">
                <input type="checkbox" name="requires_checkout" value="1" class="peer sr-only"
                    @checked(old('requires_checkout', $event->requires_checkout ?? false))>
                <span
                    class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full bg-gray-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-maroon-700 peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-gold-400"></span>
                <span>
                    <span class="block text-sm font-medium text-gray-900">Require check-out</span>
                    <span class="block text-xs text-gray-500">Students must be scanned again when they leave.</span>
                </span>
            </label>
        </div>
    </x-card>

    {{-- Actions --}}
    <div class="flex items-center justify-end gap-4">
        <a href="{{ route('events.index') }}"
            class="text-sm font-semibold text-gray-600 hover:text-maroon-700">Cancel</a>
        <x-primary-button>Save event</x-primary-button>
    </div>
</div>
