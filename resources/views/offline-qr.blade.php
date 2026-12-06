{{-- Offline QR page. Saved on the student's phone, so it opens even with no internet.
     It has no student data in it: the QR key comes from the phone's storage (saved by the My QR page). --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#800000">
    <title>My QR (offline) · CampusEvents</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-gray-50 font-sans text-gray-900 antialiased">
    <header class="bg-maroon-700 px-4 py-4 text-center text-white">
        <div class="font-bold">CampusEvents</div>
        <div class="text-xs font-semibold uppercase tracking-wider text-gold-300">PUP Calauan</div>
    </header>

    <main class="mx-auto max-w-md px-4 py-6">
        {{-- Shown when this phone has a saved QR key --}}
        <div id="ready" class="hidden rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-sm">
            <span id="mode"
                class="rounded-full bg-gray-100 px-3 py-1 text-xs font-bold uppercase tracking-wider text-gray-700">Offline
                QR</span>
            <canvas id="qr" class="mx-auto mt-5 max-w-full rounded-lg"></canvas>
            <div id="name" class="mt-4 text-xl font-bold text-gray-900"></div>
            <div id="number" class="font-mono text-sm text-gray-600"></div>
            <div id="details" class="text-sm text-gray-500"></div>
            <div class="mt-5 h-2 overflow-hidden rounded-full bg-gray-100">
                <div id="bar" class="h-full bg-maroon-700" style="width: 100%"></div>
            </div>
            <p id="status" class="mt-2 text-xs text-gray-500">Loading code...</p>
            <p class="mt-4 rounded-lg bg-gold-50 p-3 text-left text-xs text-gray-700">This QR is made on your phone, so
                it
                works without internet. The scanner at the gate still needs internet to record it.</p>
        </div>

        {{-- Shown when this phone has never opened My QR while online --}}
        <div id="empty" class="hidden rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-sm">
            <h1 class="text-lg font-bold text-gray-900">You're offline</h1>
            <p class="mt-2 text-sm text-gray-600">To use your QR without internet, log in and open <b>My QR</b> once
                while you are online. After that, this page works anytime.</p>
            <a href="/login" class="mt-4 block rounded-lg bg-maroon-700 py-2.5 font-semibold text-white">Try again</a>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const data = window.CampusQr.load();

            if (!data) {
                document.getElementById('empty').classList.remove('hidden');
                return;
            }

            document.getElementById('ready').classList.remove('hidden');
            document.getElementById('name').textContent = data.name;
            document.getElementById('number').textContent = data.number || '';
            document.getElementById('details').textContent = data.details || '';
            if (navigator.onLine) document.getElementById('mode').textContent = 'My QR';

            window.CampusQr.start(data, {
                canvas: document.getElementById('qr'),
                bar: document.getElementById('bar'),
                status: document.getElementById('status'),
            });
        });
    </script>
</body>

</html>
