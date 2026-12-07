<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('events.show', $event) }}"
            class="mb-3 inline-flex items-center gap-1.5 text-sm font-semibold text-maroon-700 hover:underline">
            <x-icon name="back" class="h-4 w-4" /> Event details
        </a>
        <h2>Scan attendance</h2>
        <p class="mt-1 text-sm text-gray-500">{{ $event->title }} &middot; Late after
            {{ $event->lateAfter()->format('g:i A') }}
            &middot; {{ $event->isScanOpen() ? 'Check-in open' : 'Check-in closed' }}</p>
    </x-slot>

    <div class="mx-auto grid max-w-6xl gap-5 px-4 sm:px-6 lg:grid-cols-5 lg:px-8">

        {{-- Camera --}}
        <div class="lg:col-span-3">
            @unless ($event->isScanOpen())
                <x-alert type="info" class="mb-4">
                    Scanning opens at {{ $event->opensAt()->format('M j, g:i A') }} and closes at
                    {{ $event->ends_at->format('g:i A') }}.
                </x-alert>
            @endunless

            <div class="overflow-hidden rounded-2xl bg-gray-900 p-4 shadow-lg sm:p-5">
                <div id="placeholder"
                    class="flex aspect-square flex-col items-center justify-center gap-4 rounded-xl text-gray-400 sm:aspect-video">
                    <div class="flex h-40 w-40 items-center justify-center rounded-2xl border-4 border-gold-400/80">
                        <x-icon name="scan" class="h-14 w-14 text-gold-300" />
                    </div>
                    <span class="text-sm">Scan the student's phone QR or the sticker on their school ID</span>
                </div>
                <div id="reader" class="overflow-hidden rounded-xl"></div>
                <div class="mt-4 flex gap-3">
                    <button id="start" type="button"
                        class="flex-1 rounded-lg bg-maroon-700 px-4 py-3 font-semibold text-white hover:bg-maroon-600">
                        Start camera
                    </button>
                    <button id="stop" type="button"
                        class="hidden flex-1 rounded-lg border border-gray-600 px-4 py-3 font-semibold text-gray-200 hover:bg-gray-800">
                        Stop camera
                    </button>
                </div>
            </div>
        </div>

        <div class="space-y-5 lg:col-span-2">
            {{-- Result card --}}
            <div id="result" aria-live="polite"
                class="rounded-2xl border-2 border-dashed border-gray-300 bg-white p-6 text-center text-gray-500">
                Press "Start camera" to begin scanning
            </div>

            {{-- Live counter --}}
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-end justify-between gap-3">
                    <div>
                        <div class="text-sm font-medium text-gray-500">Checked in</div>
                        <div class="text-3xl font-bold text-gray-900">
                            <span id="count">{{ $checkedIn }}</span><span
                                class="text-lg font-medium text-gray-400"> / {{ $expected }}</span>
                        </div>
                    </div>
                    <a href="{{ route('events.attendees', $event) }}"
                        class="text-sm font-semibold text-maroon-700 hover:underline">Live list &rarr;</a>
                </div>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-gray-100">
                    <div id="progress" class="h-full rounded-full bg-maroon-700 transition-all duration-500"
                        style="width: {{ $expected ? min(100, round(($checkedIn / $expected) * 100)) : 0 }}%"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const EXPECTED = @json($expected);
        const LIVE_URL = @json(route('events.attendees', $event));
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
            box.className = 'rounded-2xl border-2 border-dashed border-gray-300 bg-white p-6 text-center text-gray-500';
            box.textContent = text;
        }

        // Builds the result card with textContent (safe: no HTML from names)
        function show(data, ok) {
            const styles = {
                ok: ['border-green-200 bg-green-50', 'text-green-700', 'Attendance recorded!',
                    'bg-green-100 text-green-800'
                ],
                late: ['border-amber-200 bg-amber-50', 'text-amber-700', 'Checked in, but late',
                    'bg-amber-100 text-amber-800'
                ],
                repeat: ['border-sky-200 bg-sky-50', 'text-sky-700', 'Already checked in', 'bg-sky-100 text-sky-800'],
                error: ['border-red-200 bg-red-50', 'text-red-700', 'QR not accepted', ''],
            };
            const kind = !ok ? 'error' : data.repeat ? 'repeat' : data.status === 'late' ? 'late' : 'ok';
            const [card, titleColor, title, pill] = styles[kind];

            // Phones: pops up over the bottom of the screen so the camera doesn't move
            box.className =
                `rounded-2xl border p-6 shadow-sm ${card} max-lg:fixed max-lg:inset-x-3 max-lg:bottom-20 max-lg:z-40 max-lg:max-h-[70vh] max-lg:overflow-y-auto max-lg:shadow-2xl`;
            box.replaceChildren();
            const add = (parent, tag, text, cls) => {
                const el = document.createElement(tag);
                if (cls) el.className = cls;
                if (text) el.textContent = text;
                parent.append(el);
                return el;
            };

            add(box, 'div', kind === 'error' ? '✕' : '✓', `text-3xl font-bold ${titleColor}`);
            add(box, 'div', data.title ?? title, `mt-1 text-xl font-bold ${titleColor}`);

            if (ok && data.name) {
                const student = add(box, 'div', '', 'mt-4 rounded-xl bg-white p-4 shadow-sm');
                if (data.photo_url) {
                    const img = add(student, 'img', '', 'mx-auto mb-3 h-24 w-24 rounded-full object-cover');
                    img.src = data.photo_url;
                    img.alt = '';
                }
                add(student, 'div', data.name, 'text-2xl font-bold text-gray-900');
                if (data.section) add(student, 'div', data.section, 'text-sm text-gray-500');
                const time = new Date().toLocaleTimeString([], {
                    hour: 'numeric',
                    minute: '2-digit'
                });
                add(student, 'span', `${data.status === 'late' ? 'Late' : 'On time'} · ${time}`,
                    `mt-2 inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold ${pill}`);
            }
            add(box, 'p', data.message ?? 'Something went wrong.', 'mt-3 text-sm text-gray-600');

            const link = add(box, 'a', 'View live attendance',
                'mt-4 block rounded-lg border border-gray-200 bg-white py-2 text-center text-sm font-semibold text-gray-700 hover:bg-gray-50'
            );
            link.href = LIVE_URL;

            if (data.total !== undefined) {
                counter.textContent = data.total;
                progress.style.width = (EXPECTED ? Math.min(100, data.total / EXPECTED * 100) : 0) + '%';
            }

            beep(ok);
            navigator.vibrate?.(ok ? 100 : [100, 80, 100]);

            // Back to "ready" so staff know the next result is new
            clearTimeout(resetTimer);
            // Keep the card longer when it shows a photo, so staff can compare faces
            resetTimer = setTimeout(() => idle('Ready, scan the next student'), data.photo_url ? 6000 : 3000);
        }

        async function post(url, token) {
            const res = await fetch(url, {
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
            return [res.ok, await res.json()];
        }

        async function onScan(token) {
            // Ignore the same QR while it is still in front of the camera
            if (busy || token === lastToken) return;
            busy = true;
            lastToken = token;
            try {
                const [ok, data] = await post(@json(route('events.scan.store', $event)), token);
                if (ok && data.verify) {
                    verify(data); // ID sticker: wait for staff to compare the photo
                    return;
                }
                show(data, ok);
            } catch (e) {
                show({
                    message: 'Network error. Try again.'
                }, false);
                lastToken = null;
            }
            setTimeout(() => (busy = false), 1500);
        }

        // ID sticker scanned: show the student's photo and ask staff to confirm
        function verify(data) {
            clearTimeout(resetTimer);
            box.className =
                'rounded-2xl border-2 border-gold-400 bg-gold-50 p-6 text-center shadow-sm max-lg:fixed max-lg:inset-x-3 max-lg:bottom-20 max-lg:z-40 max-lg:max-h-[80vh] max-lg:overflow-y-auto max-lg:shadow-2xl';
            box.replaceChildren();
            const add = (parent, tag, text, cls) => {
                const el = document.createElement(tag);
                if (cls) el.className = cls;
                if (text) el.textContent = text;
                parent.append(el);
                return el;
            };

            add(box, 'div', 'School ID: check the photo', 'text-sm font-bold uppercase tracking-wide text-maroon-800');
            if (data.photo_url) {
                const img = add(box, 'img', '', 'mx-auto mt-3 h-44 w-44 rounded-xl object-cover ring-4 ring-white');
                img.src = data.photo_url;
                img.alt = 'Registered photo';
            } else {
                add(box, 'div', 'No photo on file',
                    'mx-auto mt-3 flex h-44 w-44 items-center justify-center rounded-xl bg-white text-sm text-gray-400');
            }
            add(box, 'div', data.name, 'mt-3 text-2xl font-bold text-gray-900');
            add(box, 'div', [data.student_number, data.section].filter(Boolean).join(' · '), 'text-sm text-gray-600');
            add(box, 'p', data.message, 'mt-2 text-sm text-gray-700');

            const yes = add(box, 'button', '✓ Yes, check in',
                'mt-4 w-full rounded-lg bg-green-600 py-3 font-semibold text-white hover:bg-green-700');
            const no = add(box, 'button', '✕ Not the same person',
                'mt-2 w-full rounded-lg border border-red-300 bg-white py-3 font-semibold text-red-700 hover:bg-red-50');
            yes.type = no.type = 'button';

            const decide = async (url, okDecision) => {
                yes.disabled = no.disabled = true;
                try {
                    const [ok, result] = await post(url, data.token);
                    show(result, ok && okDecision);
                } catch (e) {
                    show({
                        message: 'Network error. Try again.'
                    }, false);
                }
                lastToken = null;
                setTimeout(() => (busy = false), 1500);
            };
            yes.addEventListener('click', () => decide(@json(route('events.id.confirm', $event)), true));
            no.addEventListener('click', () => decide(@json(route('events.id.reject', $event)), false));

            beep(true);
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
