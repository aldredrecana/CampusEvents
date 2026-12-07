// The student's QR is made here, on the phone, so it keeps working without internet.
// Same math as app/Support/QrToken.php: "userId.step.signature", signature = HMAC-SHA256 with the student's key.

const STORAGE_KEY = 'campusevents.qr';

async function sign(secret, message) {
    const enc = new TextEncoder();
    const key = await crypto.subtle.importKey('raw', enc.encode(secret), { name: 'HMAC', hash: 'SHA-256' }, false, [
        'sign',
    ]);
    const bytes = new Uint8Array(await crypto.subtle.sign('HMAC', key, enc.encode(message)));

    return [...bytes]
        .map((b) => b.toString(16).padStart(2, '0'))
        .join('')
        .slice(0, 16);
}

// Remember the key on this phone (called on the My QR page while online)
export function save(data) {
    const offset = data.serverTime - Date.now(); // fixes a phone clock that is a bit early or late
    localStorage.setItem(STORAGE_KEY, JSON.stringify({ ...data, offset }));
}

export function load() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_KEY));
    } catch (e) {
        return null;
    }
}

// Called when the student presses Sign out
export function forget() {
    localStorage.removeItem(STORAGE_KEY);
}

// Draw the QR now and every time the 30-second step changes
export function start(data, { canvas, bar, status }) {
    if (!window.crypto?.subtle) {
        status.textContent = 'This browser cannot make the QR here. Open the site with https://';
        return;
    }

    let shown = null;

    async function tick() {
        const seconds = Math.floor((Date.now() + (data.offset || 0)) / 1000);
        const step = Math.floor(seconds / data.step);
        const left = data.step - (seconds % data.step);

        if (step !== shown) {
            shown = step;
            const token = `${data.uid}.${step}.${await sign(data.secret, `${data.uid}.${step}`)}`;
            await window.QRCode.toCanvas(canvas, token, {
                width: 280,
                margin: 2,
                errorCorrectionLevel: 'L',
                color: { dark: '#111827', light: '#ffffff' },
            });
        }

        bar.style.width = (left / data.step) * 100 + '%';
        // Maroon -> gold (10s left) -> red (5s left)
        bar.className =
            'h-full transition-[width] duration-1000 ease-linear ' +
            (left <= 5 ? 'bg-red-600' : left <= 10 ? 'bg-gold-500' : 'bg-maroon-700');
        status.textContent = (navigator.onLine ? '' : 'Offline mode · ') + 'New code in ' + left + 's';
    }

    tick();
    setInterval(tick, 1000);
}

// Save the offline page and its CSS/JS on the phone, and turn on the service worker
export async function enableOffline(offlineUrl) {
    if (!('serviceWorker' in navigator) || !('caches' in window)) return;

    try {
        await navigator.serviceWorker.register('/sw.js');

        const cache = await caches.open('campusevents-offline');
        const res = await fetch(offlineUrl, { cache: 'reload' });
        const html = await res.clone().text();
        await cache.put(offlineUrl, res);

        // The CSS and JS files the offline page needs (their names change after each build)
        const assets = [...html.matchAll(/(?:href|src)="([^"]+\/build\/assets\/[^"]+)"/g)].map((m) => m[1]);
        await cache.addAll([...new Set(assets)]);
    } catch (e) {
        console.warn('Offline QR not saved', e);
    }
}
