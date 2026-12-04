@php $me = auth()->user(); @endphp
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

        <div class="mt-4 flex gap-3 rounded-xl border border-gold-200 bg-gold-50 p-4 text-left text-sm text-gray-700">
            <x-icon name="lock" class="h-5 w-5 text-maroon-700" />
            <p>Keep this QR private. It changes every 30 seconds, so screenshots will not work. Turn up your screen
                brightness for faster scanning.</p>
        </div>

        <a href="{{ route('dashboard') }}"
            class="mt-4 block rounded-lg border border-gray-200 bg-white py-3 text-center font-semibold text-gray-700 hover:bg-gray-50">Back
            to home</a>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const REFRESH = 30; // seconds
            const canvas = document.getElementById('qr');
            const status = document.getElementById('status');
            const bar = document.getElementById('bar');
            let left = REFRESH;
            let offline = false;

            async function refresh() {
                try {
                    const res = await fetch(@json(route('my-qr.code')), {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    if (!res.ok) throw new Error('Server returned ' + res.status);
                    const data = await res.json();
                    await window.QRCode.toCanvas(canvas, data.token, {
                        width: 280,
                        margin: 2,
                        errorCorrectionLevel: 'L',
                        color: {
                            dark: '#111827',
                            light: '#ffffff'
                        },
                    });
                    left = REFRESH;
                    offline = false;
                    canvas.classList.remove('opacity-20');
                } catch (e) {
                    // Fade the old code so staff don't scan a dead one
                    offline = true;
                    canvas.classList.add('opacity-20');
                    status.textContent = 'Cannot load code. Check your internet connection.';
                    console.error(e);
                }
            }

            // Countdown, then fetch a new code
            setInterval(() => {
                left--;
                if (left <= 0) refresh();
                const s = Math.max(left, 0);
                bar.style.width = (s / REFRESH * 100) + '%';
                // Maroon -> gold (10s left) -> red (5s left)
                bar.className = 'h-full transition-[width] duration-1000 ease-linear ' +
                    (s <= 5 ? 'bg-red-600' : s <= 10 ? 'bg-gold-500' : 'bg-maroon-700');
                if (!offline) status.textContent = 'New code in ' + s + 's';
            }, 1000);

            // Get a fresh code right away when the student comes back to this tab
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    refresh();
                    keepAwake();
                }
            });

            // Keep the phone screen on while the QR is shown (where the browser supports it)
            async function keepAwake() {
                try {
                    await navigator.wakeLock?.request('screen');
                } catch (e) {}
            }

            refresh();
            keepAwake();
        });
    </script>
</x-app-layout>
