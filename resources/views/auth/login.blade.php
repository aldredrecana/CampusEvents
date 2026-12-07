@php
    // One login view, three pages: /login (students), /organizer/login and /admin/login
    $pages = [
        'student' => [
            'badge' => 'Student portal',
            'title' => 'Welcome back',
            'intro' => 'Log in with your student number to show your QR and see your attendance.',
            'label' => 'Student number or email',
            'placeholder' => config('campus.student_number_example'),
            'action' => route('login'),
        ],
        'organizer' => [
            'badge' => 'Organizer portal',
            'title' => 'Organizer login',
            'intro' => 'For event organizers: create events, scan QR codes, and get attendance reports.',
            'label' => 'Email',
            'placeholder' => 'organizer@school.edu.ph',
            'action' => route('organizer.login'),
        ],
        'admin' => [
            'badge' => 'Admin portal',
            'title' => 'Admin login',
            'intro' => 'For campus administrators: users, the student masterlist, and the activity log.',
            'label' => 'Email',
            'placeholder' => 'admin@school.edu.ph',
            'action' => route('admin.login'),
        ],
    ];
    $page = $pages[$portal];
@endphp
<x-guest-layout>
    <div class="mb-7">
        <span
            class="{{ $portal === 'student' ? 'bg-gold-100 text-maroon-800' : 'bg-maroon-700 text-white' }} inline-block rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider">{{ $page['badge'] }}</span>
        <h1 class="mt-3 font-heading text-3xl font-bold tracking-tight text-maroon-800">{{ $page['title'] }}</h1>
        <span class="mt-3 block h-1 w-12 rounded-full bg-gold-400"></span>
        <p class="mt-3 text-sm leading-relaxed text-gray-500">{{ $page['intro'] }}</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ $page['action'] }}" class="space-y-5" x-data="{ show: false }"
        onsubmit="sessionStorage.setItem('campusevents.tab', '1')">
        @csrf

        {{-- Email or student number --}}
        <div>
            <x-input-label for="email" :value="$page['label']" />
            <div class="relative mt-1.5">
                <x-icon name="user"
                    class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-maroon-300" />
                <x-text-input id="email" class="block w-full pl-11" type="text" name="email" :value="old('email')"
                    required autofocus autocomplete="username" placeholder="{{ $page['placeholder'] }}" />
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        {{-- Password with show/hide --}}
        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Password" />
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}"
                        class="text-xs font-semibold text-maroon-700 hover:underline">Forgot password?</a>
                @endif
            </div>
            <div class="relative mt-1.5">
                <x-icon name="lock"
                    class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-maroon-300" />
                <x-text-input id="password" class="block w-full pl-11 pr-16" x-bind:type="show ? 'text' : 'password'"
                    type="password" name="password" required autocomplete="current-password" />
                <button type="button" @click="show = !show"
                    class="absolute right-2 top-1/2 -translate-y-1/2 rounded-md px-2 py-1 text-xs font-bold text-maroon-700 hover:bg-maroon-50"
                    x-text="show ? 'Hide' : 'Show'">Show</button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <button type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-maroon-700 to-maroon-800 py-3.5 font-bold text-white shadow-lg shadow-maroon-900/25 transition hover:from-maroon-800 hover:to-maroon-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-400 focus-visible:ring-offset-2">
            Log in
            <x-icon name="back" class="h-4 w-4 rotate-180" />
        </button>
    </form>

    @if ($portal === 'student')
        <div class="my-7 flex items-center gap-3 text-xs font-semibold uppercase tracking-wide text-gray-400">
            <span class="h-px flex-1 bg-maroon-100"></span> New to CampusEvents? <span
                class="h-px flex-1 bg-maroon-100"></span>
        </div>

        <a href="{{ route('register') }}"
            class="block w-full rounded-xl border-2 border-gold-400 bg-gold-50 py-3 text-center font-bold text-maroon-800 transition hover:bg-gold-100">
            Create a student account
        </a>
    @endif

    {{-- Links to the other login pages --}}
    <p class="mt-6 text-center text-sm text-gray-500">
        @if ($portal === 'student')
            Staff?
            <a href="{{ route('organizer.login') }}" class="font-semibold text-maroon-700 hover:underline">Organizer
                login</a>
            &middot;
            <a href="{{ route('admin.login') }}" class="font-semibold text-maroon-700 hover:underline">Admin login</a>
        @else
            Are you a student?
            <a href="{{ route('login') }}" class="font-semibold text-maroon-700 hover:underline">Student login</a>
        @endif
    </p>

    <p class="mt-6 flex items-center justify-center gap-1.5 text-xs text-gray-400">
        <x-icon name="lock" class="h-3.5 w-3.5" /> Secure attendance, without the paperwork.
    </p>
</x-guest-layout>
