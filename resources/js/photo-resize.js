// Shrinks a photo in the browser before it is uploaded (max 800 px, JPEG).
// Phone photos are often 3-8 MB, but most servers only accept 2 MB uploads.
// A face photo only needs to be small, so this also makes uploads and scanning faster.
const MAX_SIZE = 800;

async function shrink(file) {
    const bitmap = await createImageBitmap(file);
    const scale = Math.min(1, MAX_SIZE / Math.max(bitmap.width, bitmap.height));

    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));

    return new File([blob], 'photo.jpg', { type: 'image/jpeg' });
}

async function resizeInput(input) {
    try {
        const files = new DataTransfer();
        files.items.add(await shrink(input.files[0]));
        input.files = files.files;
    } catch (e) {
        // The browser could not read the image (e.g. an unusual format): upload it as it is
        console.warn('Photo not resized', e);
    }
}

// Every <input type="file" data-resize> gets its photo shrunk as soon as one is picked
document.addEventListener('change', (event) => {
    const input = event.target;
    if (input.matches?.('input[type=file][data-resize]') && input.files[0]) {
        input.resizing = resizeInput(input);
    }
});

// If "Save" is clicked while a photo is still being shrunk, wait for it, then send the form
document.addEventListener('submit', async (event) => {
    const form = event.target;
    const busy = [...form.elements].filter((el) => el.resizing);
    if (!busy.length) return;

    event.preventDefault();
    await Promise.all(busy.map((el) => el.resizing));
    busy.forEach((el) => (el.resizing = null));
    form.requestSubmit(event.submitter);
});
