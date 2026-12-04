<x-app-layout>
    <x-slot name="header">
        <h2>Scan: {{ $event->title }}</h2>
        <p class="text-sm text-gray-500">{{ $event->venue }} &middot; {{ $event->starts_at->format('M d, h:i A') }} -
            {{ $event->ends_at->format('h:i A') }}</p>
    </x-slot>

    <div class="mx-auto max-w-xl space-y-4 px-4 py-6 sm:px-6 lg:px-8">
        @unless ($event->isScanOpen())
            <x-alert type="info">
                Scanning opens at {{ $event->opensAt()->format('M d, h:i A') }} and closes at
                {{ $event->ends_at->format('h:i A') }}.
            </x-alert>
        @endunless

        {{-- Live counter --}}
        <x-card class="p-4">
            <div class="flex items-end justify-between gap-3">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Checked in</div>
                    <div class="text-3xl font-bold text-maroon-700">
                        <span id="count">{{ $checkedIn }}</span><span class="text-lg font-medium text-gray-400"> /
                            {{ $expected }}</span>
                    </div>
                </div>
                <a href="{{ route('events.attendees', $event) }}"
                    class="text-sm font-semibold text-maroon-700 hover:underline">View attendees &rarr;</a>
            </div>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-maroon-100">
                <div id="progress" class="h-full rounded-full bg-maroon-700 transition-all duration-500"
                    style="width: {{ $expected ? min(100, round(($checkedIn / $expected) * 100)) : 0 }}%"></div>
            </div>
        </x-card>

        {{-- Big result banner, readable from arm's length --}}
        <div id="result" aria-live="polite"
            class="rounded-2xl border-2 border-dashed border-maroon-200 bg-white p-6 text-center text-lg font-semibold text-gray-500">
            Press "Start camera" to begin scanning
        </div>

        {{-- Camera --}}
        <div class="overflow-hidden rounded-2xl bg-maroon-950 shadow-lg">
            <div id="placeholder" class="flex aspect-square flex-col items-center justify-center gap-3 text-maroon-200">
                <svg class="h-16 w-16" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 13.5 9.375v-4.5Z" />
                </svg>
                <span class="text-sm">Camera is off</span>
            </div>
            <div id="reader" class="w-full"></div>
            <div class="flex gap-2 p-3">
                <button id="start" type="button"
                    class="flex-1 rounded-lg bg-gold-400 px-4 py-3 font-semibold text-maroon-900 hover:bg-gold-300">
                    Start camera
                </button>
                <button id="stop" type="button"
                    class="hidden flex-1 rounded-lg border border-maroon-600 px-4 py-3 font-semibold text-maroon-100 hover:bg-maroon-900">
                    Stop camera
                </button>
            </div>
        </div>
    </div>

    <script>
        const EXPECTED = @json($expected);
        const box = document.getElementById('result');
        const counter = document.getElementById('count');
        const progress = document.getElementById('progress');
        const startBtn = document.getElementById('start');
        const stopBtn = document.getElementById('stop');
        const placeholder = document.getElementById('placeholder');

        let busy = false;
        let lastToken = null;
        let resetTimer;
        let scanner;

        // Short beep: high tone = success, low tone = error
        function beep(ok) {
            try {
                const ctx = new(window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                osc.frequency.value = ok ? 880 : 220;
                osc.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + (ok ? 0.15 : 0.4));
            } catch (e) {}
        }

        function idle(text) {
            box.className =
                'rounded-2xl border-2 border-dashed border-maroon-200 bg-white p-6 text-center text-lg font-semibold text-gray-500';
            box.textContent = text;
        }

        // Builds the banner with textContent (safe, no HTML injection from names)
        function show(data, ok) {
            let color, label;
            if (!ok) {
                color = 'bg-red-600';
                label = 'Not accepted';
            } else if (data.repeat) {
                color = 'bg-sky-600';
                label = 'Already scanned';
            } else if (data.status === 'late') {
                color = 'bg-amber-500';
                label = 'Late';
            } else {
                color = 'bg-green-600';
                label = 'On time';
            }

            box.className = `rounded-2xl p-6 text-center text-white shadow-lg ${color}`;
            box.replaceChildren();
            const add = (text, cls) => {
                const d = document.createElement('div');
                d.className = cls;
                d.textContent = text;
                box.append(d);
            };

            add(label, 'text-sm font-bold uppercase tracking-widest opacity-90');
            if (ok && data.name) {
                add(data.name, 'mt-1 text-3xl font-bold leading-tight');
                if (data.section) add(data.section, 'opacity-90');
            }
            add(data.message ?? 'Something went wrong.', ok ? 'mt-2 text-sm opacity-80' : 'mt-1 text-xl font-semibold');

            if (data.total !== undefined) {
                counter.textContent = data.total;
                progress.style.width = (EXPECTED ? Math.min(100, data.total / EXPECTED * 100) : 0) + '%';
            }

            beep(ok);
            navigator.vibrate?.(ok ? 100 : [100, 80, 100]);

            // Go back to "ready" so staff know the next result is new
            clearTimeout(resetTimer);
            resetTimer = setTimeout(() => idle('Ready, scan the next student'), 2500);
        }

        async function onScan(token) {
            // Ignore the same QR while it is still in front of the camera
            if (busy || token === lastToken) return;
            busy = true;
            lastToken = token;
            try {
                const res = await fetch(@json(route('events.scan.store', $event)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        token
                    }),
                });
                const data = await res.json();
                show(data, res.ok);
            } catch (e) {
                show({
                    message: 'Network error. Try again.'
                }, false);
                lastToken = null;
            }
            setTimeout(() => (busy = false), 1500);
        }

        startBtn.addEventListener('click', async () => {
            scanner ??= new window.Html5Qrcode('reader');
            try {
                await scanner.start({
                    facingMode: 'environment'
                }, {
                    fps: 10,
                    qrbox: {
                        width: 240,
                        height: 240
                    }
                }, onScan, () => {});
                placeholder.classList.add('hidden');
                startBtn.classList.add('hidden');
                stopBtn.classList.remove('hidden');
                idle("Ready, point the camera at a student's QR");
            } catch (e) {
                show({
                    message: 'Camera not available. Allow camera access (use localhost or HTTPS).'
                }, false);
            }
        });

        stopBtn.addEventListener('click', async () => {
            await scanner?.stop();
            placeholder.classList.remove('hidden');
            stopBtn.classList.add('hidden');
            startBtn.classList.remove('hidden');
            idle('Press "Start camera" to begin scanning');
        });
    </script>
</x-app-layout>
