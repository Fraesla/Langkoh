# Langkoh

> Langkah saketek, Masa Depan Gadang

Absensi sekolah dengan scan wajah. Laravel 12, SQLite, Bootstrap, dan face-api. Tampilan bernuansa Minang.

## Menjalankan

Kebutuhan: PHP 8.2+, Composer. Library JavaScript sudah disalin ke `public/`, jadi Node tidak diperlukan.

Pemasangan di komputer lain:

    composer install
    copy .env.example .env
    php artisan key:generate
    php artisan migrate --seed     (akan menawarkan membuat database.sqlite)

Sehari-hari, buka tiga terminal:

    php artisan serve --port=8001
    php artisan queue:work         (notifikasi orang tua)
    php artisan schedule:work      (menandai alpa pukul 15.00)

Buka http://localhost:8001

## Akun contoh (password: `password`, hanya untuk komputer lokal)

| Email | Peran |
|---|---|
| admin@langkoh.test | Semua menu pengelolaan (tidak ikut absensi, jadwal, dan gaji) |
| kepala@langkoh.test | Pantau, setujui izin pegawai, sahkan gaji |
| guru@langkoh.test | Absensi kelasnya, presensi dan slip sendiri |
| kiosk@langkoh.test | Halaman scan saja |

## Cara memakai tiap fitur

1. **Akun** (admin): menu Akun, isi nama, email, password, dan peran.
2. **Kelas** (admin): menu Kelas, isi nama, tingkat, wali kelas, lalu Tambah.
3. **Siswa** (admin): menu Siswa, Tambah Siswa. Mematikan "Aktif" menghapus data wajahnya.
4. **Daftar wajah** (admin): tombol Wajah, centang persetujuan orang tua, klik Mulai Scan (3 sampel diambil otomatis). Tombol "Lihat Foto Hasil Scan" menampilkan fotonya; foto disimpan terenkripsi di `storage/app/private/faces`.
5. **Jam & Libur** (admin): jam buka absen, batas terlambat, jam pulang, tanggal libur.
6. **Kiosk**: lihat ke kamera sampai progress bar penuh, lalu menjauh sebelum scan berikutnya. Scan pertama = masuk, scan setelah jam pulang = pulang.
7. **Izin / Sakit**: pilih siswa, tanggal, alasan, lampiran (opsional), lalu Setujui atau Tolak.
8. **Rekap**: pilih tanggal dan kelas. Status bisa diubah manual. Unduh CSV untuk Excel.

## Lokasi, bukti absen, dan pasang aplikasi

- **Radius lokasi:** isi titik sekolah di menu Jam & Libur (tombol "Pakai lokasi saya"). Kosong = tidak diperiksa. Lokasi laptop tanpa GPS bisa meleset jauh.
- **Bukti absen:** foto, koordinat, dan waktu tiap absen masuk/pulang ada di kolom Bukti pada Rekap.
- **Pasang aplikasi:** di Chrome/Edge, halaman login menawarkan pemasangan (hanya lewat localhost atau HTTPS).

## Modul sekolah

- **Kartu QR:** Data Siswa -> Kartu QR (atau cetak per kelas). Tunjukkan ke kamera kiosk. Kartu hilang: Ubah siswa -> Ganti kode QR.
- **Wali kelas:** Absensi Siswa -> tombol "Catat datang/pulang".
- **WhatsApp:** bawaan mode simulasi (dicatat, tidak dikirim). Untuk mengirim: isi WHATSAPP_DRIVER=fonnte dan WHATSAPP_TOKEN di .env, lalu restart queue:work.
- **Presensi guru:** menu Presensi Saya (foto + lokasi). Shift dan jadwal mengajar di Jadwal & Shift. Koreksi dan persetujuan izin di Presensi Guru.
- **Gaji:** isi gaji di Guru & Akun, potongan dan lembur di Pengaturan, lalu Gaji & Kinerja -> Hitung. Disahkan oleh akun Kepala Sekolah.
- **Impor / ekspor:** impor siswa dan guru dari CSV (Excel: Simpan Sebagai CSV). Laporan diunduh sebagai CSV; PDF lewat tombol Cetak.
- **Aplikasi (PWA):** tombol "Download Aplikasi" di halaman login. Di HP perlu alamat HTTPS.

## Cara kerja scan

Kamera -> browser mengubah wajah menjadi 128 angka -> Laravel membandingkannya dengan data terdaftar
(`app/Services/FaceMatcher.php`) -> jika jaraknya <= ambang batas, absensi dicatat.

## Pengaturan

- `FACE_THRESHOLD` di `.env` (bawaan 0.5). Perkecil jika wajah tertukar, perbesar sedikit jika sering tidak dikenali.
- Hari sekolah: `config/attendance.php`.
- `ATTENDANCE_SCHEDULE=false` di `.env` mematikan jadwal untuk uji coba (scan pertama = masuk, kedua = pulang, tanpa alpa).
- Tes: `php artisan test`

## Sebelum dipakai sungguhan

- Notifikasi WhatsApp masih simulasi sampai penyedia diisi di .env.
- Belum ada cek keaslian wajah (foto bisa lolos), jadi tetap siapkan petugas.
- Ganti akun contoh dan password-nya.
- Jangan ganti `APP_KEY` setelah ada data wajah, karena data tidak bisa dibaca lagi.
- Kamera lewat jaringan membutuhkan HTTPS.
- Data wajah adalah data pribadi sensitif (UU PDP): minta persetujuan orang tua dan sediakan absen manual.
