(() => {
    const password = document.getElementById('password');
    const toggle = document.getElementById('toggle');
    toggle.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        toggle.textContent = show ? 'Tutup' : 'Lihat';
        toggle.setAttribute('aria-pressed', show);
    });

    const popup = document.getElementById('pasang');
    const download = document.getElementById('unduh');
    const help = document.getElementById('cara');
    let installEvent = null;

    if ('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js');

    // Sudah dibuka sebagai aplikasi terpasang: tombol unduh tidak diperlukan
    if (window.matchMedia('(display-mode: standalone)').matches || navigator.standalone) {
        download.hidden = true;
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        installEvent = event;
        if (!sessionStorage.getItem('pasang-nanti')) popup.hidden = false;
    });
    window.addEventListener('appinstalled', () => {
        popup.hidden = true;
        download.hidden = true;
    });

    const explain = () => {
        if (!window.isSecureContext) return 'Pemasangan hanya bisa lewat alamat HTTPS atau localhost.';
        if (/iphone|ipad|ipod/i.test(navigator.userAgent)) return 'Di Safari: ketuk tombol Bagikan, lalu "Tambah ke Layar Utama".';
        return 'Buka menu browser, lalu pilih "Instal aplikasi" atau "Tambahkan ke layar utama". Jika tidak ada, aplikasi mungkin sudah terpasang.';
    };

    const install = async () => {
        popup.hidden = true;
        if (!installEvent) {
            help.textContent = explain();
            help.hidden = false;
            return;
        }
        const event = installEvent;
        installEvent = null; // satu event hanya bisa dipakai sekali
        await event.prompt();
    };

    download.addEventListener('click', install);
    document.getElementById('pasang-ya').addEventListener('click', install);
    document.getElementById('pasang-nanti').addEventListener('click', () => {
        popup.hidden = true;
        sessionStorage.setItem('pasang-nanti', '1');
    });
})();
