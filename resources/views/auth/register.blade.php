<x-guest-layout>
    <div class="mb-6">
        <h1 class="font-heading text-3xl font-bold tracking-tight text-maroon-800">Create your account</h1>
        <span class="mt-3 block h-1 w-12 rounded-full bg-gold-400"></span>
        <p class="mt-3 text-sm leading-relaxed text-gray-500">One QR for every campus event. It takes about a minute.
        </p>
    </div>

    @php $select = 'mt-1.5 block w-full'; @endphp

    <form method="POST" action="{{ route('register') }}" class="space-y-5" x-data="{ show: false }"
        onsubmit="sessionStorage.setItem('campusevents.tab', '1')">
        @csrf

        <div>
            <x-input-label for="name" value="Full name" />
            <x-text-input id="name" class="mt-1.5 block w-full" type="text" name="name" :value="old('name')"
                required autofocus autocomplete="name" placeholder="e.g. Juan Dela Cruz" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')"
                required autocomplete="username" placeholder="you@example.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        {{-- Student details --}}
        <div class="rounded-2xl border border-gold-300 bg-gold-50/60 p-4">
            <div class="text-xs font-bold uppercase tracking-wide text-maroon-700">Student details</div>
            <div class="mt-3 space-y-4">
                <div>
                    <x-input-label for="student_number" value="Student number" />
                    <x-text-input id="student_number" class="mt-1.5 block w-full font-mono" type="text"
                        name="student_number" :value="old('student_number')" required
                        placeholder="{{ config('campus.student_number_example') }}" />
                    <x-input-error :messages="$errors->get('student_number')" class="mt-2" />
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <x-input-label for="course" value="Program" />
                        <select id="course" name="course" class="{{ $select }}" required>
                            <option value="">Select</option>
                            @foreach (config('campus.courses') as $course)
                                <option value="{{ $course }}" @selected(old('course') === $course)>{{ $course }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="year_level" value="Year" />
                        <select id="year_level" name="year_level" class="{{ $select }}" required>
                            <option value="">Select</option>
                            @foreach ([1, 2, 3, 4] as $y)
                                <option value="{{ $y }}" @selected(old('year_level') == $y)>{{ $y }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="section" value="Section" />
                        <x-text-input id="section" class="mt-1.5 block w-full" type="text" name="section"
                            :value="old('section')" required placeholder="e.g. 1" />
                    </div>
                </div>
                <x-input-error :messages="array_merge($errors->get('course'), $errors->get('year_level'), $errors->get('section'))" />
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="password" value="Password (at least 8 characters)" />
                <x-text-input id="password" class="mt-1.5 block w-full" x-bind:type="show ? 'text' : 'password'"
                    type="password" name="password" required minlength="8" autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="password_confirmation" value="Confirm password" />
                <x-text-input id="password_confirmation" class="mt-1.5 block w-full"
                    x-bind:type="show ? 'text' : 'password'" type="password" name="password_confirmation" required
                    minlength="8" autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>
        </div>
        <label class="inline-flex items-center gap-2 text-sm text-gray-600">
            <input type="checkbox" x-model="show" class="rounded border-gray-300 text-maroon-700 focus:ring-maroon-600">
            Show passwords
        </label>

        <button type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-maroon-700 to-maroon-800 py-3.5 font-bold text-white shadow-lg shadow-maroon-900/25 transition hover:from-maroon-800 hover:to-maroon-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-400 focus-visible:ring-offset-2">
            Create account
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-gray-600">
        Already have an account?
        <a href="{{ route('login') }}" class="font-semibold text-maroon-700 hover:underline">Log in</a>
    </p>
</x-guest-layout>