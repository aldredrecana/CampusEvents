@csrf
@php
    $pill =
        'inline-block select-none rounded-full border border-gray-200 bg-white px-4 py-1.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 peer-checked:border-maroon-700 peer-checked:bg-maroon-700 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-gold-400 peer-focus-visible:ring-offset-1';
    $field =
        'mt-1 block w-full rounded-lg border-gray-200 bg-gray-50 focus:border-maroon-600 focus:bg-white focus:ring-maroon-600';
    $startValue = old('starts_at', isset($event) ? $event->starts_at->format('Y-m-d\TH:i') : '');
    $graceValue = old('grace_minutes', $event->grace_minutes ?? 15);
@endphp

{{-- x-data: works out the check-in times live while you type --}}
<div class="grid gap-6 lg:grid-cols-3" x-data="{
    start: @js($startValue),
    grace: @js((int) $graceValue),
    opensBefore: @js((int) config('campus.checkin_opens_minutes_before')),
    time(offsetMinutes) {
        if (!this.start) return '--';
        const d = new Date(this.start);
        d.setMinutes(d.getMinutes() + (Number(offsetMinutes) || 0));
        return d.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
    },
}">

    <div class="space-y-5 lg:col-span-2">
        {{-- Details --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <h3 class="font-semibold text-gray-900">Event details</h3>
            <div class="mt-4 space-y-4">
                <div>
                    <x-input-label for="title" value="Event title *" />
                    <input id="title" name="title" class="{{ $field }}"
                        placeholder="e.g. Research & Innovation Forum" value="{{ old('title', $event->title ?? '') }}"
                        required>
                    <x-input-error :messages="$errors->get('title')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="venue" value="Venue *" />
                    <input id="venue" name="venue" class="{{ $field }}"
                        placeholder="e.g. Campus Multi-purpose Hall" value="{{ old('venue', $event->venue ?? '') }}"
                        required>
                    <x-input-error :messages="$errors->get('venue')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="description" value="Description (optional)" />
                    <textarea id="description" name="description" rows="3" class="{{ $field }}">{{ old('description', $event->description ?? '') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Schedule --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <h3 class="font-semibold text-gray-900">Schedule</h3>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="starts_at" value="Starts at *" />
                    <input id="starts_at" name="starts_at" type="datetime-local" class="{{ $field }}"
                        x-model="start" value="{{ $startValue }}" required>
                    <x-input-error :messages="$errors->get('starts_at')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="ends_at" value="Ends at *" />
                    <input id="ends_at" name="ends_at" type="datetime-local" class="{{ $field }}"
                        value="{{ old('ends_at', isset($event) ? $event->ends_at->format('Y-m-d\TH:i') : '') }}"
                        required>
                    <x-input-error :messages="$errors->get('ends_at')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="grace_minutes" value="Late after (minutes past start) *" />
                    <input id="grace_minutes" name="grace_minutes" type="number" min="0"
                        class="{{ $field }}" x-model.number="grace" value="{{ $graceValue }}" required>
                    <x-input-error :messages="$errors->get('grace_minutes')" class="mt-2" />
                </div>
                <div>
                    <x-input-label value="Late cutoff" />
                    <div class="mt-1 rounded-lg border border-dashed border-gray-300 px-3 py-2.5 text-sm font-semibold text-gray-700"
                        x-text="time(grace)">--</div>
                </div>
            </div>
        </div>

        {{-- Who must attend --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <h3 class="font-semibold text-gray-900">Who must attend</h3>
            <p class="text-sm text-gray-500">Leave a group empty to include everyone.</p>
            <div class="mt-4 space-y-5">
                <div>
                    <x-input-label value="Programs" />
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
                    <input id="target_sections" name="target_sections" class="{{ $field }}"
                        placeholder="e.g. 1, 2 (blank = all sections)"
                        value="{{ old('target_sections', isset($event) ? implode(', ', $event->target_sections ?? []) : '') }}">
                </div>

                {{-- Toggle switch --}}
                <label class="flex cursor-pointer items-start gap-3 border-t border-gray-100 pt-4">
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
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('events.index') }}"
                class="rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancel</a>
            <x-primary-button>{{ isset($event) ? 'Save changes' : 'Create event' }}</x-primary-button>
        </div>
    </div>

    {{-- Check-in window explainer, updates as you type --}}
    <aside class="space-y-4 lg:sticky lg:top-6 lg:self-start">
        <div class="rounded-xl border border-gold-200 bg-gold-50 p-5">
            <h3 class="font-semibold text-gray-900">A clear check-in window</h3>
            <ul class="mt-3 space-y-3 text-sm">
                <li>
                    <div class="flex items-center gap-2 font-semibold text-green-700"><span
                            class="h-2 w-2 rounded-full bg-green-600"></span>On time</div>
                    <p class="text-gray-600">Scanned from <b x-text="time(-opensBefore)">--</b> until <b
                            x-text="time(grace)">--</b>.</p>
                </li>
                <li>
                    <div class="flex items-center gap-2 font-semibold text-amber-700"><span
                            class="h-2 w-2 rounded-full bg-amber-500"></span>Late</div>
                    <p class="text-gray-600">Scanned after <b x-text="time(grace)">--</b>, until the event ends.</p>
                </li>
                <li>
                    <div class="flex items-center gap-2 font-semibold text-red-700"><span
                            class="h-2 w-2 rounded-full bg-red-600"></span>Absent</div>
                    <p class="text-gray-600">No valid scan for this event.</p>
                </li>
            </ul>
        </div>
        <p class="px-1 text-xs text-gray-500">All times use Philippine Standard Time. Your staff can start scanning
            {{ config('campus.checkin_opens_minutes_before') }} minutes before the event starts.</p>
    </aside>
</div>
