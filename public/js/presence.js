(async () => {
    const button = document.getElementById('absen');
    if (!button) return;
    const video = document.getElementById('video');
    const info = document.getElementById('info');

    try {
        if (!navigator.mediaDevices) throw new Error('Kamera hanya bisa dipakai lewat localhost atau HTTPS.');
        video.srcObject = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
        await video.play();
    } catch (e) {
        info.textContent = 'Kamera tidak bisa dibuka: ' + e.message;
        return;
    }
    info.textContent = 'Foto dan lokasi diambil saat tombol ditekan.';
    button.disabled = false;

    button.addEventListener('click', async () => {
        button.disabled = true;
        info.textContent = 'Mengambil lokasi...';
        try {
            const photo = FaceCamera.snapshot(video);
            const location = await FaceCamera.location();
            const res = await fetch(button.dataset.url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': FaceCamera.csrf() },
                body: JSON.stringify({ action: button.dataset.action, photo, ...location }),
            });
            const data = await res.json();
            info.textContent = data.message;
            if (res.ok) return setTimeout(() => window.location.reload(), 1200);
        } catch (e) {
            info.textContent = 'Gagal: ' + e.message;
        }
        button.disabled = false;
    });
})();
