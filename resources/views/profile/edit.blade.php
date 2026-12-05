<x-app-layout>
    <x-slot name="header">
        <h2>Profile</h2>
        <p class="mt-1 text-sm text-gray-500">Your account details and password.</p>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Who you are --}}
            <aside class="lg:sticky lg:top-6 lg:self-start">
                <div class="rounded-xl border border-gray-200 bg-white p-5 text-center shadow-sm">
                    <span
                        class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-maroon-700 text-2xl font-bold text-white">
                        {{ Str::upper(Str::substr($user->name, 0, 1)) }}
                    </span>
                    <div class="mt-3 font-semibold text-gray-900">{{ $user->name }}</div>
                    <div class="text-sm text-gray-500">{{ $user->email }}</div>
                    <span
                        class="mt-2 inline-block rounded-full bg-maroon-50 px-3 py-0.5 text-xs font-bold uppercase tracking-wide text-maroon-700">{{ $user->role }}</span>
                    @if ($user->student_number)
                        <dl class="mt-4 space-y-1 border-t border-gray-100 pt-4 text-left text-sm">
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Student no.</dt>
                                <dd class="font-mono">{{ $user->student_number }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Program</dt>
                                <dd>{{ $user->course }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Year &amp; section</dt>
                                <dd>{{ $user->year_level }}-{{ $user->section }}</dd>
                            </div>
                        </dl>
                        <p class="mt-3 text-xs text-gray-400">Wrong program or section? Ask an admin to fix it.</p>
                    @endif
                </div>
            </aside>

            <div class="space-y-6 lg:col-span-2">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                    @include('profile.partials.update-profile-information-form')
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                    @include('profile.partials.update-password-form')
                </div>
                <div class="rounded-xl border border-red-200 bg-white p-5 shadow-sm sm:p-6">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
