@php $select = 'mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-maroon-600 focus:ring-maroon-600'; @endphp
<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('admin.users.index') }}"
            class="mb-3 inline-flex items-center gap-1.5 text-sm font-semibold text-maroon-700 hover:underline">
            <x-icon name="back" class="h-4 w-4" /> Back to users
        </a>
        <h2>Edit {{ $user->name }}</h2>
        <p class="mt-1 text-sm text-gray-500">{{ $user->email }} &middot; Changes are saved in the activity log.</p>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="grid gap-6 lg:grid-cols-3">
            @csrf
            @method('PATCH')

            <div class="space-y-5 lg:col-span-2">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="font-semibold text-gray-900">Role</h3>
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        @foreach (['student' => 'Shows a QR and sees own attendance.', 'organizer' => 'Creates events and manages attendance.', 'admin' => 'Full access, including users.'] as $r => $hint)
                            <label class="cursor-pointer">
                                <input type="radio" name="role" value="{{ $r }}" class="peer sr-only"
                                    @checked(old('role', $user->role) === $r)>
                                <span
                                    class="block h-full rounded-xl border border-gray-200 p-4 transition hover:bg-gray-50 peer-checked:border-maroon-700 peer-checked:bg-maroon-50 peer-checked:ring-1 peer-checked:ring-maroon-700">
                                    <span class="block font-semibold text-gray-900">{{ ucfirst($r) }}</span>
                                    <span class="mt-1 block text-xs text-gray-500">{{ $hint }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('role')" class="mt-2" />
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="font-semibold text-gray-900">Student details</h3>
                    <div class="mt-4 space-y-4">
                        <div>
                            <x-input-label for="student_number" value="Student number" />
                            <x-text-input id="student_number" name="student_number" class="mt-1 block w-full font-mono"
                                :value="old('student_number', $user->student_number)" placeholder="{{ config('campus.student_number_example') }}" />
                            <x-input-error :messages="$errors->get('student_number')" class="mt-2" />
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <x-input-label for="course" value="Program" />
                                <select id="course" name="course" class="{{ $select }}">
                                    <option value="">None</option>
                                    @foreach (config('campus.courses') as $c)
                                        <option value="{{ $c }}" @selected(old('course', $user->course) === $c)>
                                            {{ $c }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <x-input-label for="year_level" value="Year" />
                                <select id="year_level" name="year_level" class="{{ $select }}">
                                    <option value="">None</option>
                                    @foreach ([1, 2, 3, 4] as $y)
                                        <option value="{{ $y }}" @selected((int) old('year_level', $user->year_level) === $y)>
                                            {{ $y }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <x-input-label for="section" value="Section" />
                                <x-text-input id="section" name="section" class="mt-1 block w-full"
                                    :value="old('section', $user->section)" />
                            </div>
                        </div>
                        <x-input-error :messages="array_merge(
                            $errors->get('course'),
                            $errors->get('year_level'),
                            $errors->get('section'),
                        )" />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('admin.users.index') }}"
                        class="rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">Cancel</a>
                    <x-primary-button>Save changes</x-primary-button>
                </div>
            </div>

            <aside class="space-y-3 lg:sticky lg:top-6 lg:self-start">
                <div class="rounded-xl border border-gold-200 bg-gold-50 p-5 text-sm text-gray-700">
                    <h3 class="font-semibold text-gray-900">Good to know</h3>
                    <ul class="mt-2 list-disc space-y-1 ps-5">
                        <li>Students only see events for their program, year and section.</li>
                        <li>You cannot remove your own admin role.</li>
                        <li>Every change is recorded in the activity log.</li>
                    </ul>
                </div>
            </aside>
        </form>
    </div>
</x-app-layout>
