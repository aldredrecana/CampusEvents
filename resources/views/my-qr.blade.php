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
            <p class="mt-4 text-sm text-gray-500">Show this QR to event staff when you arrive.</p>
        </div>
    </x-slot>

    {{-- The countdown bar changes color from the script: bg-maroon-700 bg-gold-500 bg-red-600 --}}
    <div class="mx-auto max-w-md px-4 sm:px-6">
        <div class="app-card overflow-hidden">
            {{-- Top of the pass --}}
            <div
                class="relative overflow-hidden bg-gradient-to-br from-maroon-700 via-maroon-800 to-maroon-950 px-6 pb-20 pt-6 text-center">
                <svg class="pointer-events-none absolute -right-10 -top-12 h-40 w-40 rotate-12 text-gold-400/30"
                    aria-hidden="true">
                    <use href="#app-blob" />
                </svg>
                <svg class="pointer-events-none absolute -bottom-14 -left-10 h-36 w-36 -rotate-12 text-white/10"
                    aria-hidden="true">
                    <use href="#app-blob" />
                </svg>
                <span
                    class="relative inline-block rounded-full bg-gold-400 px-3.5 py-1 text-xs font-extrabold uppercase tracking-widest text-maroon-900">Personal
                    student QR</span>
            </div>

            {{-- The QR, sitting on the edge of the pass --}}
            <div class="relative -mt-14 px-6 pb-6 text-center">
                <div class="mx-auto w-fit max-w-full rounded-3xl bg-white p-3 shadow-xl shadow-maroon-900/20 ring-4 ring-gold-400">
                    <canvas id="qr" class="mx-auto max-w-full rounded-xl transition-opacity"></canvas>
                </div>

                <div class="mt-5 font-heading text-2xl font-bold text-maroon-800">{{ $me->name }}</div>
                @if ($me->student_number)
                    <div class="mt-1 font-mono text-sm font-semibold text-gray-700">{{ $me->student_number }}</div>
                    <div class="text-sm text-gray-500">{{ $me->course }} &middot; Year {{ $me->year_level }}
                        &middot;
                        Section
                        {{ $me->section }}</div>
                @endif

                {{-- Countdown bar so students can see when the code changes --}}
                <div class="mt-6 h-2.5 overflow-hidden rounded-full bg-maroon-100">
                    <div id="bar" class="h-full bg-maroon-700" style="width: 100%"></div>
                </div>
                <p id="status" class="mt-2 text-xs font-semibold text-gray-500">Loading code...</p>
            </div>
        </div>

        @if (session('success'))
            <x-alert class="mt-4">{{ session('success') }}</x-alert>
        @endif

        <div
            class="mt-4 flex gap-3 rounded-2xl border border-gold-300 bg-gold-50 p-4 text-left text-sm text-gray-700">
            <x-icon name="lock" class="h-5 w-5 shrink-0 text-maroon-700" />
            <p>Keep this QR private. It changes every 30 seconds, so screenshots will not work. Turn up your screen
                brightness for faster scanning.</p>
        </div>

        <div class="mt-3 flex gap-3 rounded-2xl border border-green-200 bg-green-50 p-4 text-left text-sm text-gray-700">
            <x-icon name="qr" class="h-5 w-5 shrink-0 text-green-700" />
            <p><span class="font-bold text-green-800">Works offline.</span> Your QR is made on this phone, so it
                still works with no load or Wi-Fi. Open this site once while online, then you can open it anytime.</p>
        </div>

        <a href="{{ route('dashboard') }}"
            class="mt-4 block rounded-xl border-2 border-maroon-700 bg-white py-3 text-center font-bold text-maroon-700 transition hover:bg-maroon-50">Back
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