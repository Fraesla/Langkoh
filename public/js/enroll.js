(async () => {
    const video = document.getElementById('video');
    const info = document.getElementById('info');
    const bar = document.getElementById('bar');
    const captureButton = document.getElementById('capture');
    const consent = document.getElementById('consent');
    const NEEDED = 3;
    const progress = (count) => {
        const percent = Math.round(count * 100 / NEEDED);
        bar.style.width = percent + '%';
        bar.textContent = percent + '%';
        bar.parentElement.setAttribute('aria-valuenow', percent);
    };

    try {
        info.textContent = 'Memuat model wajah...';
        await FaceCamera.start(video);
    } catch (e) {
        info.textContent = 'Kamera tidak bisa dibuka: ' + e.message;
        return;
    }

    info.textContent = 'Lihat ke kamera, lalu klik Mulai Scan.';
    captureButton.disabled = false;

    captureButton.addEventListener('click', async () => {
        if (!consent.checked) {
            info.textContent = 'Centang persetujuan orang tua/wali terlebih dahulu.';
            return;
        }
        captureButton.disabled = true;
        const samples = [];
        const photos = [];
        progress(0);

        try {
            const deadline = Date.now() + 20000;
            while (samples.length < NEEDED) {
                if (Date.now() > deadline) {
                    info.textContent = 'Wajah tidak terdeteksi, coba lagi.';
                    progress(0);
                    return;
                }
                info.textContent = 'Memindai wajah, tahan sebentar...';
                const photo = FaceCamera.snapshot(video); // diambil bersamaan dengan frame yang dipindai
                const face = await FaceCamera.detect(video, true);
                if (face) {
                    photos.push(photo);
                    samples.push(Array.from(face.descriptor));
                    progress(samples.length);
                }
                await FaceCamera.sleep(700);
            }

            info.textContent = 'Menyimpan...';
            const res = await fetch(captureButton.dataset.url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': FaceCamera.csrf() },
                body: JSON.stringify({ consent: true, samples, photos }),
            });
            const data = await res.json();
            info.textContent = data.message;
            if (res.ok) setTimeout(() => location.reload(), 1500);
        } catch (e) {
            info.textContent = 'Gagal: ' + e.message;
        } finally {
            captureButton.disabled = false;
        }
    });
})();
