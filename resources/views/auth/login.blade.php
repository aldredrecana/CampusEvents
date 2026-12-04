<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <h1 class="text-2xl font-bold tracking-tight text-gray-900">Welcome back</h1>
        <p class="mb-5 mt-1 text-sm text-gray-500">Your account automatically determines your role.</p>

        <!-- Email or student number -->
        <div>
            <x-input-label for="email" value="Email or student number" />
            <x-text-input id="email" class="mt-1 block w-full" type="text" name="email" :value="old('email')" required
                autofocus autocomplete="username" placeholder="{{ config('campus.student_number_example') }}" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required
                autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="mt-4 block">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox"
                    class="rounded border-gray-300 text-maroon-600 shadow-sm focus:ring-maroon-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="mt-4 flex items-center justify-end">
            @if (Route::has('password.request'))
                <a class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:ring-offset-2"
                    href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="ms-3">
                {{ __('Log in') }}
            </x-primary-button>
        </div>

        <div class="mt-6 border-t pt-4 text-center">
            <p class="text-sm text-gray-600">Don't have an account yet?</p>
            <a href="{{ route('register') }}"
                class="mt-2 inline-flex items-center rounded-md border border-maroon-700 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-800 transition hover:bg-maroon-700 hover:text-white">
                Register
            </a>
        </div>
    </form>
</x-guest-layout>
