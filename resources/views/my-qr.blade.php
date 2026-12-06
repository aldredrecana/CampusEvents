@php
    $me = auth()->user();
    // Everything the phone needs to make the QR by itself (also saved for offline use)
    $qr = [
        'uid' => $me->id,
        'secret' => $me->qrSecret(),
        'step' => \App\Support\QrToken::STEP,
        'serverTime' => now()->getTimestampMs(),
        'name' => $me->name,
        'number' => $me->student_number,
        'details' => $me->course ? "{$me->course} · Year {$me->year_level} · Section {$me->section}" : '',
    ];
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="text-center">
            <h2>You're ready to check in</h2>
            <p class="mt-1 text-sm text-gray-500">Show this QR to event staff when you arrive.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-md px-4 sm:px-6">
        <div class="rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-sm">
            <span
                class="rounded-full bg-maroon-50 px-3 py-1 text-xs font-bold uppercase tracking-wider text-maroon-700">Personal
                student QR</span>

            <canvas id="qr" class="mx-auto mt-5 max-w-full rounded-lg transition-opacity"></canvas>

            <div class="mt-4 text-xl font-bold text-gray-900">{{ $me->name }}</div>
            @if ($me->student_number)
                <div class="font-mono text-sm text-gray-600">{{ $me->student_number }}</div>
                <div class="text-sm text-gray-500">{{ $me->course }} &middot; Year {{ $me->year_level }} &middot;
                    Section
                    {{ $me->section }}</div>
            @endif

            {{-- Countdown bar so students can see when the code changes --}}
            <div class="mt-5 h-2 overflow-hidden rounded-full bg-gray-100">
                <div id="bar" class="h-full bg-maroon-700" style="width: 100%"></div>
            </div>
            <p id="status" class="mt-2 text-xs text-gray-500">Loading code...</p>
        </div>

        @if (session('success'))
            <x-alert class="mt-4">{{ session('success') }}</x-alert>
        @endif

        <div class="mt-4 flex gap-3 rounded-xl border border-gold-200 bg-gold-50 p-4 text-left text-sm text-gray-700">
            <x-icon name="lock" class="h-5 w-5 shrink-0 text-maroon-700" />
            <p>Keep this QR private. It changes every 30 seconds, so screenshots will not work. Turn up your screen
                brightness for faster scanning.</p>
        </div>

        <div class="mt-3 flex gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-left text-sm text-gray-700">
            <x-icon name="qr" class="h-5 w-5 shrink-0 text-green-700" />
            <p><span class="font-semibold text-green-800">Works offline.</span> Your QR is made on this phone, so it
                still works with no load or Wi-Fi. Open this site once while online, then you can open it anytime.</p>
        </div>

        <a href="{{ route('dashboard') }}"
            class="mt-4 block rounded-lg border border-gray-200 bg-white py-3 text-center font-semibold text-gray-700 hover:bg-gray-50">Back
            to home</a>

        {{-- Lost your phone? A new key makes the QR on the old phone stop working --}}
        <form method="POST" action="{{ route('my-qr.reset') }}" class="mt-3 text-center"
            onsubmit="return confirm('Make a new QR key? Your QR on other phones will stop working.')">
            @csrf
            <button class="text-xs font-semibold text-gray-500 hover:text-maroon-700 hover:underline">Lost your phone?
                Reset my QR key</button>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Save the key on this phone, then make the QR here (no internet needed after this)
            window.CampusQr.save(@json($qr));
            window.CampusQr.start(window.CampusQr.load(), {
                canvas: document.getElementById('qr'),
                bar: document.getElementById('bar'),
                status: document.getElementById('status'),
            });
            window.CampusQr.enableOffline(@json(route('offline-qr', absolute: false)));

            // Keep the phone screen on while the QR is shown (where the browser supports it)
            const keepAwake = () => navigator.wakeLock?.request('screen').catch(() => {});
            keepAwake();
            document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' &&
            keepAwake());
        });
    </script>
</x-app-layout>
