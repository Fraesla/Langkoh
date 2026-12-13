(async () => {
    const video = document.getElementById('video');
    const info = document.getElementById('info');
    const bar = document.getElementById('bar');
    const hint = document.getElementById('hint');
    const show = (text, type = 'secondary') => {
        info.textContent = text;
        info.className = 'alert fs-4 mb-3 alert-' + type;
    };

    // Jam berjalan dari waktu server
    const clock = document.getElementById('jam');
    const base = Number(clock.dataset.seconds);
    const loaded = Date.now();
    const pad = (n) => String(n).padStart(2, '0');
    setInterval(() => {
        const s = (base + Math.floor((Date.now() - loaded) / 1000)) % 86400;
        clock.textContent = `${pad(Math.floor(s / 3600))}:${pad(Math.floor(s / 60) % 60)}:${pad(s % 60)}`;
    }, 1000);
    const progress = (percent) => {
        bar.style.width = percent + '%';
        bar.textContent = percent + '%';
        bar.parentElement.setAttribute('aria-valuenow', percent);
    };

    try {
        show('Memuat model wajah...');
        await FaceCamera.start(video);
    } catch (e) {
        show('Kamera tidak bisa dibuka: ' + e.message, 'danger');
        return;
    }

    // Baca kartu QR siswa dari frame kamera; null jika tidak ada kartu Langkoh
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d', { willReadFrequently: true });
    const readCard = () => {
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        context.drawImage(video, 0, 0);
        const frame = context.getImageData(0, 0, canvas.width, canvas.height);
        const code = jsQR(frame.data, frame.width, frame.height, { inversionAttempts: 'dontInvert' });
        return code && code.data.startsWith('LANGKOH:') ? code.data.slice(8) : null;
    };

    // Wajah harus terlihat di beberapa frame sebelum dikirim. Setelah satu scan, tunggu
    // wajah dan kartu keluar dari kamera agar orang yang sama tidak tercatat dua kali.
    const NEEDED = 10;
    let frames, missed, done;
    const reset = () => {
        frames = 0;
        missed = 0;
        done = false;
        progress(0);
        hint.textContent = '';
        show('Arahkan wajah atau kartu QR ke kamera');
    };
    const finish = () => {
        progress(100);
        hint.textContent = 'Menjauh dari kamera untuk scan berikutnya.';
        done = true;
    };
    reset();

    while (true) {
        let pause = 100;
        try {
            const token = readCard();
            const face = token ? null : await FaceCamera.detect(video);
            missed = token || face ? 0 : missed + 1;

            if (done) {
                if (missed >= 5) reset();
            } else if (token) {
                show('Membaca kartu...', 'info');
                progress(50);
                await send('/kiosk/qr', { token }, FaceCamera.snapshot(video));
                finish();
            } else if (face) {
                frames = Math.min(frames + 1, NEEDED);
                progress(frames * 90 / NEEDED);
                show('Memindai wajah, tahan sebentar...', 'warning');

                if (frames === NEEDED) {
                    const photo = FaceCamera.snapshot(video); // bukti absen
                    const full = await FaceCamera.detect(video, true);
                    if (full) {
                        show('Memproses...', 'info');
                        await send('/kiosk/scan', { descriptor: Array.from(full.descriptor) }, photo);
                        finish();
                    }
                }
            } else if (frames && missed >= 3) {
                reset();
            }
        } catch (e) {
            reset();
            show('Gagal memproses, coba lagi', 'danger');
            pause = 3000;
        }
        await FaceCamera.sleep(pause);
    }

    async function send(url, body, photo) {
        const location = await FaceCamera.location();
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': FaceCamera.csrf() },
            body: JSON.stringify({ ...body, photo, ...location }),
        });

        // Sesi login habis: muat ulang halaman
        if (res.status === 401 || res.status === 419) return window.location.reload();

        const data = await res.json();
        show((data.name ? data.name + ' - ' : '') + data.message, res.ok ? 'success' : 'danger');

        if (data.redirect) {
            await FaceCamera.sleep(1500); // beri waktu membaca hasil scan
            window.location.href = data.redirect;
        }
    }
})();
