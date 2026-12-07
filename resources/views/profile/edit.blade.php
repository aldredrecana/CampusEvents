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
                    @if ($user->photo_path)
                        <img src="{{ $user->photoUrl() }}" alt="Photo of {{ $user->name }}"
                            class="mx-auto h-20 w-20 rounded-full object-cover ring-2 ring-gold-400">
                    @else
                        <span
                            class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-maroon-700 text-2xl font-bold text-white">
                            {{ Str::upper(Str::substr($user->name, 0, 1)) }}
                        </span>
                    @endif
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

                {{-- School ID: photo + QR sticker (students only) --}}
                @if ($user->role === 'student')
                    <div class="mt-4 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h3 class="font-semibold text-gray-900">School ID check-in</h3>
                        <p class="mt-1 text-sm text-gray-500">No phone at an event? Show your school ID with your
                            CampusEvents sticker. Staff will see your photo to confirm it's you.</p>

                        @if ($user->photo_path)
                            <p class="mt-3 flex items-center gap-2 text-sm font-semibold text-green-700">
                                <x-icon name="check" class="h-4 w-4" /> Photo saved
                            </p>
                            <p class="text-xs text-gray-400">Only an admin can change your photo.</p>
                        @else
                            <form method="POST" action="{{ route('profile.photo') }}" enctype="multipart/form-data"
                                class="mt-3 space-y-2">
                                @csrf
                                <label for="photo" class="block text-sm font-medium text-gray-700">Upload a clear
                                    photo of
                                    your face</label>
                                <input id="photo" type="file" name="photo" accept="image/*" capture="user"
                                    required
                                    class="block w-full text-sm file:me-3 file:rounded-lg file:border-0 file:bg-maroon-700 file:px-3 file:py-2 file:font-semibold file:text-white">
                                <x-input-error :messages="$errors->get('photo')" />
                                <p class="text-xs text-gray-400">Like an ID picture: face the camera, no sunglasses. You
                                    can upload only once.</p>
                                <x-primary-button>Save photo</x-primary-button>
                            </form>
                        @endif

                        @if (session('status') === 'photo-saved')
                            <x-alert class="mt-3">Photo saved.</x-alert>
                        @endif

                        <a href="{{ route('id-sticker') }}" target="_blank"
                            class="mt-4 flex items-center justify-center gap-2 rounded-lg border border-gray-200 py-2 text-sm font-semibold text-maroon-700 hover:bg-maroon-50">
                            <x-icon name="qr" class="h-4 w-4" /> Print my ID sticker
                        </a>
                    </div>
                @endif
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
