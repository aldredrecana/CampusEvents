<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-gray-900">Welcome back</h1>
        <p class="mt-1 text-sm text-gray-500">Log in to see your events. Your account decides what you can do.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4" x-data="{ show: false }">
        @csrf

        {{-- Email or student number --}}
        <div>
            <x-input-label for="email" value="Email or student number" />
            <div class="relative mt-1">
                <x-icon name="user"
                    class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" />
                <x-text-input id="email" class="block w-full pl-10" type="text" name="email" :value="old('email')"
                    required autofocus autocomplete="username"
                    placeholder="{{ config('campus.student_number_example') }}" />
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
            <div class="relative mt-1">
                <x-icon name="lock"
                    class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" />
                <x-text-input id="password" class="block w-full pl-10 pr-16" x-bind:type="show ? 'text' : 'password'"
                    type="password" name="password" required autocomplete="current-password" />
                <button type="button" @click="show = !show"
                    class="absolute right-2 top-1/2 -translate-y-1/2 rounded-md px-2 py-1 text-xs font-semibold text-gray-500 hover:bg-gray-100"
                    x-text="show ? 'Hide' : 'Show'">Show</button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="inline-flex items-center gap-2">
            <input id="remember_me" type="checkbox" name="remember"
                class="rounded border-gray-300 text-maroon-700 shadow-sm focus:ring-maroon-600">
            <span class="text-sm text-gray-600">Keep me logged in</span>
        </label>

        <button type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-lg bg-maroon-700 py-3 font-semibold text-white shadow-sm transition hover:bg-maroon-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-400 focus-visible:ring-offset-2">
            Log in
            <x-icon name="back" class="h-4 w-4 rotate-180" />
        </button>
    </form>

    <div class="my-6 flex items-center gap-3 text-xs font-medium uppercase tracking-wide text-gray-400">
        <span class="h-px flex-1 bg-gray-200"></span> New to CampusEvents? <span class="h-px flex-1 bg-gray-200"></span>
    </div>

    <a href="{{ route('register') }}"
        class="block w-full rounded-lg border border-gray-200 bg-white py-3 text-center font-semibold text-gray-700 transition hover:bg-gray-50">
        Create a student account
    </a>

    <p class="mt-6 flex items-center justify-center gap-1.5 text-xs text-gray-400">
        <x-icon name="lock" class="h-3.5 w-3.5" /> Secure attendance, without the paperwork.
    </p>
</x-guest-layout>
