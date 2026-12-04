<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold">My QR Code</h2>
    </x-slot>
    <div class="mx-auto max-w-md px-4 py-8 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-2xl border border-maroon-100 bg-white text-center shadow-lg">
            {{-- ID card header --}}
            <div class="relative overflow-hidden border-b-4 border-gold-400 px-6 py-5 text-white">
                <x-campus-photo />
                <div class="relative flex items-center gap-4 text-left">
                    <x-application-logo class="h-14 w-14 shrink-0" />
                    <div class="min-w-0">
                        <div class="text-xs font-bold uppercase tracking-widest text-gold-300">PUP Calauan &middot;
                            Student</div>
                        <div class="truncate font-display text-xl font-bold">{{ auth()->user()->name }}</div>
                        @if (auth()->user()->student_number)
                            <div class="text-sm text-maroon-100">
                                {{ auth()->user()->student_number }} &middot;
                                {{ auth()->user()->course }}
                                {{ auth()->user()->year_level }}-{{ auth()->user()->section }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="p-6">
                <canvas id="qr" class="mx-auto max-w-full rounded-lg transition-opacity"></canvas>

                {{-- Countdown bar so students can see when the code changes --}}
                <div class="mt-4 h-2 overflow-hidden rounded-full bg-maroon-100">
                    <div id="bar" class="h-full bg-maroon-700" style="width: 100%"></div>
                </div>
                <p id="status" class="mt-2 text-xs text-gray-500">Loading code...</p>
                <p class="mt-3 text-sm text-gray-600">Show this to the staff at the entrance.<br>
                    Turn up your screen brightness. Screenshots will not work.</p>
            </div>
        </div>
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
                        width: 320,
                        margin: 2,
                        errorCorrectionLevel: 'L',
                        color: {
                            dark: '#4d080a',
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
