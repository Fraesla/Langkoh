// Jam berjalan memakai waktu server (bukan jam perangkat), sekaligus menggeser penanda garis waktu
(() => {
    const clock = document.getElementById('jam');
    const base = Number(clock.dataset.seconds);
    const line = document.querySelector('.garis-waktu');
    const start = Number(line.dataset.start);
    const end = Number(line.dataset.end);
    const reload = line.dataset.reload === '1';
    const loaded = Date.now();
    const pad = (n) => String(n).padStart(2, '0');
    const now = document.querySelector('.kini');

    setInterval(() => {
        let seconds = base + Math.floor((Date.now() - loaded) / 1000);
        // Lewat batas garis waktu atau ganti hari: muat ulang agar jadwal dihitung lagi.
        // Halaman siswa tidak dimuat ulang karena tautannya punya masa berlaku.
        if (reload && seconds >= Math.min(end, 86400)) return window.location.reload();
        seconds %= 86400;

        const hm = pad(Math.floor(seconds / 3600)) + ':' + pad(Math.floor(seconds / 60) % 60);
        clock.textContent = hm + ':' + pad(seconds % 60);

        const percent = Math.min(100, Math.max(0, ((seconds - start) / (end - start)) * 100)) + '%';
        document.querySelector('.garis-waktu .isi').style.width = percent;
        now.style.left = percent;
        now.firstElementChild.textContent = hm;
        document.querySelectorAll('.langkah li').forEach((li) => {
            if (Number(li.dataset.at) <= seconds) {
                li.classList.add('lewat');
                li.classList.remove('berikut');
            }
        });
    }, 1000);
})();
