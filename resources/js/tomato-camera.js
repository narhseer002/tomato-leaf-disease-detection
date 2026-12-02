const form = document.getElementById('analysis-form');
if (form) {
    const imageInput = document.getElementById('image');
    const cameraInput = document.getElementById('camera-input');
    const cameraButton = document.getElementById('camera-button');
    const galleryButton = document.getElementById('gallery-button');
    const submit = document.getElementById('submit-button');
    const preview = document.getElementById('preview');
    const error = document.getElementById('photo-error');
    const progress = document.getElementById('progress');
    const result = document.getElementById('analysis-result');
    let busy = false, preparing = false, prepared = false, generation = 0, objectUrl, preparedFile;
    function controls() {
        submit.disabled = busy || preparing || !prepared;
        cameraButton.disabled = galleryButton.disabled = busy || preparing;
        document.getElementById('spinner').classList.toggle('hidden', !busy);
        document.getElementById('button-label').textContent = busy ? 'Analyzing tomato leaf...' : 'Analyze tomato leaf';
        form.setAttribute('aria-busy', String(busy || preparing));
    }
    function showError(message) {
        error.textContent = message;
        error.classList.remove('hidden');
        error.focus({preventScroll: true});
        error.scrollIntoView({behavior: 'smooth', block: 'nearest'});
    }
    function resetResult(title, message) {
        const card = document.createElement('section');
        card.className = 'rounded-3xl border border-stone-200 bg-white p-7';
        const heading = document.createElement('h2');
        heading.className = 'text-xl font-semibold text-emerald-950'; heading.textContent = title;
        const detail = document.createElement('p');
        detail.className = 'mt-3 text-sm leading-7 text-slate-600'; detail.textContent = message;
        card.append(heading, detail); result.replaceChildren(card);
    }
    async function decode(file) {
        if ('createImageBitmap' in window) return createImageBitmap(file, {imageOrientation: 'from-image'});
        const url = URL.createObjectURL(file);
        const image = new Image();
        try {
            image.src = url;
            await new Promise((resolve, reject) => { image.onload = resolve; image.onerror = reject; });
            return image;
        } finally { URL.revokeObjectURL(url); }
    }
    async function prepare(file) {
        if (!file || busy) return;
        const ticket = ++generation;
        prepared = false; preparedFile = null; preparing = true; controls(); error.classList.add('hidden');
        resetResult('Waiting for analysis', 'Prepare this photo, then choose Analyze tomato leaf to see its possible matches.');
        document.getElementById('photo-preview').classList.add('hidden');
        progress.textContent = 'Preparing your photo...';
        let bitmap;
        try {
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) throw new Error('Choose a JPEG, PNG or WebP image. Export HEIC photos as JPEG first.');
            if (file.size > 25 * 1024 * 1024) throw new Error('This file is too large to prepare safely. Choose a photo under 25 MB.');
            bitmap = await decode(file);
            if (ticket !== generation) return;
            if (Math.min(bitmap.width, bitmap.height) < 224) throw new Error('Choose a larger photo, at least 224 pixels on each side.');
            if (bitmap.width * bitmap.height > 60_000_000) throw new Error('Choose a lower-resolution camera photo, under 60 megapixels.');
            const scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(bitmap.width * scale); canvas.height = Math.round(bitmap.height * scale);
            const ctx = canvas.getContext('2d');
            if (!ctx) throw new Error('Photo preparation is unavailable in this browser. Try a current browser.');
            ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.90));
            if (!blob || blob.size > 5 * 1024 * 1024) throw new Error('The prepared photo is still too large. Retake it at a lower resolution.');
            if (ticket !== generation) return;
            const fileToUpload = new File([blob], 'tomato-leaf.jpg', {type: 'image/jpeg'});
            preparedFile = fileToUpload;
            const transfer = new DataTransfer(); transfer.items.add(fileToUpload); imageInput.files = transfer.files;
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = URL.createObjectURL(blob); preview.src = objectUrl;
            document.getElementById('photo-preview').classList.remove('hidden');
            document.getElementById('file-info').textContent = `${canvas.width} x ${canvas.height} pixels - ${(blob.size / 1024 / 1024).toFixed(2)} MB prepared for analysis`;
            progress.textContent = 'Photo ready. Check that one tomato leaf is clear and centered.';
            prepared = true;
        } catch (e) {
            if (ticket === generation) { imageInput.value = ''; progress.textContent = ''; showError(e.message || 'This image could not be opened. Choose another photo.'); }
        } finally {
            bitmap?.close?.();
            if (ticket === generation) { preparing = false; controls(); }
        }
    }
    cameraButton.addEventListener('click', () => cameraInput.click());
    galleryButton.addEventListener('click', () => imageInput.click());
    cameraInput.addEventListener('change', () => { const photo = cameraInput.files[0]; cameraInput.value = ''; prepare(photo); });
    imageInput.addEventListener('change', () => prepare(imageInput.files[0]));
    const drop = document.getElementById('dropzone');
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(name => drop.addEventListener(name, event => { event.preventDefault(); event.stopPropagation(); }));
    drop.addEventListener('dragover', () => drop.classList.add('ring-2', 'ring-emerald-600'));
    ['dragleave', 'drop'].forEach(name => drop.addEventListener(name, () => drop.classList.remove('ring-2', 'ring-emerald-600')));
    drop.addEventListener('drop', event => { if (!preparing) prepare(event.dataTransfer.files[0]); });
    async function request(url, options = {}, milliseconds = 15000) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), milliseconds);
        try { return await fetch(url, {...options, signal: controller.signal}); }
        finally { clearTimeout(timeout); }
    }
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || preparing || !prepared || !form.reportValidity()) return;
        busy = true; controls(); error.classList.add('hidden');
        resetResult('Analyzing this photo', 'Please keep this page open while the image is checked.');
        try {
            const deadline = Date.now() + 180000;
            while (true) {
                const ready = await request(form.dataset.healthUrl, {headers: {Accept: 'application/json'}});
                if (ready.status === 401 || ready.redirected) throw new Error('Your session expired. Use Login to sign in again.');
                if (!ready.ok) throw new Error('The analysis service is unavailable. Your selected photo is kept here; try again shortly.');
                const health = await ready.json();
                if (health.status === 'ready') break;
                if (health.status !== 'loading') throw new Error('The model is unavailable. Please try again later.');
                if (Date.now() > deadline) throw new Error('Model initialization is taking too long. Please try again later.');
                progress.textContent = 'Preparing the model. Keep this page open...';
                await new Promise(resolve => setTimeout(resolve, 2500));
            }
            progress.textContent = 'Checking photo quality and analyzing the leaf...';
            const bodyToSend = new FormData(form);
            bodyToSend.set('image', preparedFile);
            const response = await request(form.action, {method: 'POST', body: bodyToSend, headers: {Accept: 'application/json'}}, 150000);
            if (response.status === 401 || response.redirected) throw new Error('Your session expired. Use Login to sign in again.');
            if (response.status === 419) throw new Error('This page has expired. Refresh and select your photo again.');
            if (!response.headers.get('content-type')?.includes('application/json')) throw new Error('The service returned an unexpected response. Please try again shortly.');
            const body = await response.json();
            if (!response.ok) throw new Error(Object.values(body.errors || {}).flat()[0] || body.message || 'Analysis failed. Please try another clear tomato leaf photo.');
            if (typeof body.html !== 'string' || !body.prediction) throw new Error('The result was incomplete. Please try again.');
            // This HTML is rendered by our own escaped Blade partial, not from the uploaded file.
            result.innerHTML = body.html;
            progress.textContent = body.prediction.uncertain ? 'Analysis finished with an uncertain result. Review the guidance.' : 'Analysis complete. Review the possible matches.';
            result.focus({preventScroll: true}); result.scrollIntoView({behavior: 'smooth', block: 'start'});
        } catch (e) { progress.textContent = ''; resetResult('Analysis not completed', 'Review the message beside your photo. You can retake it or retry when the service is available.'); showError(e.name === 'AbortError' ? 'The request took too long. Your photo is still selected; try again shortly.' : e.message); }
        finally { busy = false; controls(); }
    });
    controls();
}
