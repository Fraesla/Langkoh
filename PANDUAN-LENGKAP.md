# Panduan Lengkap Langkoh: dari Laravel sampai PWA

> Langkah saketek, Masa Depan Gadang

Isi panduan:

1. Gambaran aplikasi
2. Alat dan pemasangan
3. Data (database)
4. Pengguna dan hak akses
5. Alur sistem
6. Langkah membuat dari nol
7. PWA
8. Menjalankan, menguji, dan memakai sungguhan

---

## 1. Gambaran aplikasi

Langkoh adalah aplikasi presensi sekolah untuk siswa dan guru.

| Bagian | Teknologi |
|---|---|
| Server | Laravel 12 (PHP 8.2) |
| Database | SQLite (bisa MySQL lewat phpMyAdmin, belum diuji) |
| Tampilan | Blade, Bootstrap 5.3, CSS sendiri (`public/css/langkoh.css`) |
| Scan wajah | face-api di browser |
| Kartu QR | jsQR (membaca), qrcode-generator (membuat) |
| Aplikasi terpasang | PWA (manifest dan service worker) |

```
Browser / PWA  ──▶  Route  ──▶  Middleware (login, peran)  ──▶  Controller  ──▶  Service  ──▶  Database
                                                                     │
                                                                     └──▶  Antrean (queue)  ──▶  WhatsApp
```

Susunan folder yang penting:

| Folder | Isi |
|---|---|
| `routes/web.php` | semua alamat halaman dan siapa yang boleh membukanya |
| `app/Http/Controllers` | menerima permintaan, memeriksa isian |
| `app/Services` | aturan inti: absensi, jam kerja guru, gaji, lokasi, foto, wajah |
| `app/Models` | satu file untuk satu tabel |
| `app/Jobs`, `app/Console/Commands` | pekerjaan latar belakang dan terjadwal |
| `database/migrations` | bentuk tabel |
| `resources/views` | tampilan |
| `public` | CSS, JavaScript, gambar, model wajah, file PWA |

---

## 2. Alat dan pemasangan

Yang dibutuhkan: XAMPP (PHP 8.2 atau lebih baru), Composer, VS Code, dan browser Chrome atau Edge.

**Menjalankan Langkoh yang sudah ada di komputer lain:**

```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8001
```

Buka `http://localhost:8001`.

**Membuat proyek baru:**

```powershell
composer create-project laravel/laravel sekolah "^12.0"
cd sekolah
```

**Memakai MySQL dan phpMyAdmin** (kalau tidak mau SQLite):

1. Start Apache dan MySQL di XAMPP.
2. Buka `http://localhost/phpmyadmin`, buat database `langkoh` (collation `utf8mb4_unicode_ci`).
3. Ubah `.env`:

   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=langkoh
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. `php artisan config:clear` lalu `php artisan migrate --seed`.

Data lama di SQLite tidak ikut pindah.

---

## 3. Data (database)

### Hubungan antar tabel

```
users ──< school_classes (wali kelas) ──< students ──< attendances
  │                                          ├──< leave_requests
  │                                          ├──< face_descriptors
  │                                          ├──< scan_logs
  │                                          └──< messages
  ├──< staff_attendances ──< attendance_changes
  ├──< staff_leaves
  ├──< teacher_shifts
  ├──< teaching_schedules >── school_classes
  └──< payslips

attendance_settings (satu baris)      holidays
```

Tanda `──<` berarti "satu punya banyak".

### Akun dan sekolah

| Tabel | Kolom utama |
|---|---|
| `users` | `name`, `email`, `password`, `role`, `position` (jabatan), `employment_status`, `base_salary`, `allowance`, `bonus` |
| `attendance_settings` | `check_in_start`, `late_after`, `check_out_start`, `staff_in`, `staff_out`, `latitude`, `longitude`, `radius`, `school_year`, `semester`, `deduct_late`, `deduct_early`, `deduct_absent`, `overtime_rate` |
| `holidays` | `date`, `description` |

### Siswa

| Tabel | Kolom utama |
|---|---|
| `school_classes` | `name`, `grade`, `homeroom_teacher_id` |
| `students` | `school_class_id`, `nis` (unik), `name`, `parent_phone`, `consent_at`, `is_active`, `qr_token`, `photo` |
| `attendances` | `student_id`, `date`, `check_in_at`, `check_out_at`, `status`, `distance`, koordinat masuk dan pulang. Satu siswa satu baris per tanggal |
| `leave_requests` | `student_id`, `type` (izin/sakit), `start_date`, `end_date`, `reason`, `attachment`, `status`, `approved_by` |
| `face_descriptors` | `student_id`, `descriptor` (128 angka, terenkripsi) |
| `scan_logs` | `student_id`, `result`, `distance`, `ip_address` |
| `messages` | `student_id`, `phone`, `type`, `body`, `status` (antre/terkirim/simulasi/gagal), `error` |

### Guru

| Tabel | Kolom utama |
|---|---|
| `staff_attendances` | `user_id`, `date`, jam masuk/pulang, `status`, `late_minutes`, `early_minutes`, `overtime_minutes`, koordinat |
| `attendance_changes` | `staff_attendance_id`, `changed_by`, `before`, `after`, `reason` |
| `staff_leaves` | `user_id`, `type` (izin/sakit/cuti), tanggal, `reason`, `status`, `decided_by` |
| `teacher_shifts` | `user_id`, `day` (1 = Senin), `start`, `end` |
| `teaching_schedules` | `user_id`, `school_class_id`, `subject`, `day`, `start`, `end` |
| `payslips` | `user_id`, `period` (mis. 2026-12), komponen gaji, `adjustment`, `detail`, `status` (draf/disahkan), `approved_by` |

Tabel bawaan Laravel (`sessions`, `cache`, `jobs`, `failed_jobs`, dan lainnya) dipakai untuk login dan antrean.

### Status absensi

- **Siswa:** `hadir`, `terlambat`, `izin`, `sakit`, `alpa`
- **Guru:** `hadir`, `terlambat`, `izin`, `sakit`, `cuti`, `alpa`

---

## 4. Pengguna dan hak akses

Ada empat peran di kolom `users.role`.

| Peran | Tugas |
|---|---|
| `admin` | mengelola data dan pengaturan. **Tidak ikut absensi, jadwal, dan gaji** |
| `kepala` | memantau, memutuskan izin guru, mengesahkan gaji |
| `guru` | absensi kelas walinya, presensi dan slip sendiri |
| `kiosk` | hanya halaman scan di gerbang |

| Menu | admin | kepala | guru | kiosk |
|---|:-:|:-:|:-:|:-:|
| Dashboard | ✔ | ✔ | ✔ | |
| Data Guru, Guru & Akun | ✔ | | | |
| Pesan WhatsApp, Pengaturan | ✔ | | | |
| Jadwal & Shift | ✔ | | | |
| Presensi Guru | ✔ (koreksi) | ✔ | | |
| Gaji & Kinerja | ✔ (hitung) | ✔ (sahkan) | | |
| Presensi Saya, Izin Saya, Slip Saya | | | ✔ | |
| Data Siswa, Kelas, Wajah, Kartu QR | ✔ | | | |
| Absensi Siswa | ✔ | lihat | kelasnya | |
| Izin Siswa | ✔ | | kelasnya | |
| Laporan Siswa | ✔ | ✔ | kelasnya | |
| Kiosk scan | ✔ | | | ✔ |

Akun contoh (password `password`, **hanya untuk komputer lokal**): `admin@langkoh.test`, `kepala@langkoh.test`, `guru@langkoh.test`, `kiosk@langkoh.test`.

Hak akses dijaga di dua tempat:

1. **Route:** middleware `role`, contoh `->middleware(['auth', 'role:admin'])`.
2. **Data:** guru hanya mendapat siswa kelas walinya lewat `Student::visibleTo($user)`.

Menyembunyikan menu saja **tidak cukup**. Route-nya juga harus dibatasi.

---

## 5. Alur sistem

### Persiapan awal (sekali)

```
Admin: isi Pengaturan (jam, lokasi, gaji) ─▶ tambah Guru ─▶ tambah Kelas + wali kelas
       ─▶ tambah Siswa + HP orang tua ─▶ daftarkan wajah dan cetak kartu QR
```

### Login

```
Halaman depan ─▶ Login ─▶ periksa email dan password (maks. 5 kali per menit)
   ├─ kiosk  ─▶ halaman scan
   └─ lainnya ─▶ dashboard
```

### Daftar wajah

```
Centang persetujuan orang tua ─▶ kamera mengambil 3 sampel
  ─▶ tiap wajah jadi 128 angka ─▶ tolak kalau mirip siswa lain
  ─▶ simpan terenkripsi (angka di database, foto di storage privat)
```

### Absensi siswa di kiosk

```
Scan wajah atau kartu QR
  ─▶ cek lokasi (kalau titik sekolah diisi)
  ─▶ cek hari sekolah dan jam buka
  ─▶ kenali siswa (jarak wajah <= 0,5)
  ─▶ belum absen masuk?  ya  ─▶ catat masuk: hadir, atau terlambat bila lewat batas
                         tidak ─▶ sudah jam pulang? ─▶ catat pulang
  ─▶ simpan foto bukti ─▶ antrekan pesan WhatsApp ke orang tua
```

### Otomatis setiap hari sekolah

| Kapan | Yang dikerjakan |
|---|---|
| Setiap 5 menit, setelah batas terlambat | `absensi:belum-hadir`: memberi tahu orang tua siswa yang belum tercatat (sekali sehari) |
| Pukul 15.00 | `absensi:alpa`: siswa dan guru tanpa catatan ditandai alpa |

### Izin siswa

```
Admin / wali kelas mengisi pengajuan ─▶ menunggu ─▶ disetujui atau ditolak
  disetujui ─▶ tanggal sekolah dalam rentang diberi status izin/sakit (yang ternyata hadir tidak ditimpa)
```

### Presensi guru

```
Guru buka Presensi Saya ─▶ tekan Absen ─▶ foto + lokasi ─▶ cek radius
  ─▶ bandingkan dengan shift ─▶ hitung terlambat, pulang cepat, lembur
Lupa absen ─▶ admin mengoreksi dengan alasan (nilai lama dan baru tersimpan)
Izin/cuti ─▶ guru mengajukan ─▶ kepala sekolah memutuskan
```

### Gaji bulanan

```
Admin tekan Hitung ─▶ slip draf per guru ─▶ penyesuaian bila perlu
  ─▶ kepala sekolah mengesahkan ─▶ guru melihat slip
```

Rumus:

```
diterima = gaji pokok + tunjangan + bonus + lembur − potongan + penyesuaian
lembur   = menit lembur / 60 × tarif per jam
potongan = terlambat × potongan terlambat + pulang cepat × potongan pulang cepat + alpa × potongan alpa
```

---

## 6. Langkah membuat dari nol

Pola setiap fitur: **migration → model → controller → route → view**. Selesaikan satu fitur dan coba dulu, baru lanjut.

| Tahap | Yang dibuat |
|---|---|
| 1 | Login, logout, peran, middleware |
| 2 | Kelas, siswa, guru (CRUD) |
| 3 | Pengaturan jam dan hari libur |
| 4 | Absensi manual, lalu kartu QR |
| 5 | Scan wajah |
| 6 | Izin dan laporan (CSV, cetak) |
| 7 | Presensi guru, shift, gaji |
| 8 | Notifikasi, antrean, jadwal otomatis |
| 9 | PWA |

### 6.1 Peran dan middleware

```powershell
php artisan make:migration add_role_to_users_table --table=users
php artisan make:middleware EnsureRole
```

Migration:

```php
public function up(): void
{
    Schema::table('users', fn (Blueprint $t) => $t->string('role')->default('guru'));
}
```

Tambahkan `'role'` ke `$fillable` di model `User`.

`app/Http/Middleware/EnsureRole.php`:

```php
public function handle(Request $request, Closure $next, string ...$roles)
{
    abort_unless(in_array($request->user()?->role, $roles, true), 403);

    return $next($request);
}
```

Daftarkan di `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias(['role' => \App\Http\Middleware\EnsureRole::class]);
})
```

### 6.2 Contoh satu fitur lengkap: kelas

```powershell
php artisan make:model SchoolClass -m
php artisan make:controller ClassController
```

Migration:

```php
Schema::create('school_classes', function (Blueprint $t) {
    $t->id();
    $t->string('name')->unique();
    $t->unsignedTinyInteger('grade');
    $t->timestamps();
});
```

Model:

```php
class SchoolClass extends Model
{
    protected $fillable = ['name', 'grade'];
}
```

Controller:

```php
public function index()
{
    return view('classes', ['classes' => SchoolClass::orderBy('name')->get()]);
}

public function store(Request $request)
{
    SchoolClass::create($request->validate([
        'name'  => ['required', 'max:30', 'unique:school_classes'],
        'grade' => ['required', 'integer', 'between:1,12'],
    ]));

    return back()->with('success', 'Kelas ditambahkan.');
}
```

Route (`routes/web.php`), dipakai setelah login dari tahap 1 jadi:

```php
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/kelas', [ClassController::class, 'index']);
    Route::post('/kelas', [ClassController::class, 'store']);
});
```

View (`resources/views/classes.blade.php`):

```blade
<form method="POST" action="/kelas">
    @csrf
    <input name="name" placeholder="Nama kelas" required>
    <input name="grade" type="number" placeholder="Tingkat" required>
    <button>Tambah</button>
</form>

@foreach ($classes as $class)
    <p>{{ $class->name }} (tingkat {{ $class->grade }})</p>
@endforeach
```

`@csrf` wajib ada di setiap form. `{{ }}` otomatis mengamankan teks dari sisipan kode.

### 6.3 Aturan absensi

Taruh di satu service supaya scan wajah, kartu QR, dan wali kelas memakai aturan yang sama. Contoh lengkap: `app/Services/StudentAttendance.php`.

### 6.4 Scan wajah

- Browser mengubah wajah menjadi 128 angka (`public/js/face-camera.js`). Pustaka face-api ada di `public/vendor` dan modelnya di `public/models`; salin kedua folder itu dari Langkoh.
- Server mencari angka yang paling dekat (`app/Services/FaceMatcher.php`):

```
jarak = √( Σ (angka_scan − angka_tersimpan)² )
cocok bila jarak terkecil <= 0,5
```

- Ambang batas diatur di `.env`: `FACE_THRESHOLD`. Perkecil bila wajah tertukar.
- Kamera hanya bisa dipakai lewat `localhost` atau HTTPS.

### 6.5 Notifikasi dan jadwal

`routes/console.php`:

```php
Schedule::command('absensi:alpa')->dailyAt('15:00');
Schedule::command('absensi:belum-hadir')->everyFiveMinutes();
```

Pesan dikirim lewat antrean supaya kiosk tidak menunggu. Bawaannya mode **simulasi** (hanya dicatat). Untuk benar-benar mengirim:

```
WHATSAPP_DRIVER=fonnte
WHATSAPP_TOKEN=token-dari-penyedia
```

Lalu jalankan ulang `queue:work`.

---

## 7. PWA

PWA membuat website bisa dipasang seperti aplikasi, di HP maupun laptop. Butuh empat hal.

### 7.1 Ikon

`public/img/icon-192.png` (192×192) dan `public/img/icon-512.png` (512×512).

### 7.2 `public/manifest.webmanifest`

```json
{
    "id": "/",
    "name": "Langkoh - Presensi Sekolah",
    "short_name": "Langkoh",
    "start_url": "/login",
    "scope": "/",
    "display": "standalone",
    "background_color": "#fbf5e9",
    "theme_color": "#6e0f1f",
    "icons": [
        { "src": "/img/icon-192.png", "sizes": "192x192", "type": "image/png" },
        { "src": "/img/icon-512.png", "sizes": "512x512", "type": "image/png" },
        { "src": "/img/icon-512.png", "sizes": "512x512", "type": "image/png", "purpose": "maskable" }
    ]
}
```

Hubungkan di `<head>`:

```html
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#6e0f1f">
<link rel="apple-touch-icon" href="/img/icon-192.png">
```

### 7.3 `public/sw.js` (service worker)

```js
// Hanya halaman "sedang offline" yang disimpan. Data absensi selalu diambil dari server.
const CACHE = 'langkoh-v1';
const OFFLINE = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.add(OFFLINE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys()
        .then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))))
        .then(() => self.clients.claim()));
});

self.addEventListener('fetch', (event) => {
    if (event.request.mode === 'navigate') {
        event.respondWith(fetch(event.request).catch(() => caches.match(OFFLINE)));
    }
});
```

Buat juga `public/offline.html` berisi pesan "Tidak ada koneksi".

Halaman yang berisi data **sengaja tidak disimpan**, supaya data siswa tidak tertinggal di perangkat.

### 7.4 Tombol pasang

```html
<button type="button" id="unduh">Download Aplikasi</button>
```

```js
let installEvent = null;
if ('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js');

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installEvent = event;
});

document.getElementById('unduh').addEventListener('click', async () => {
    if (!installEvent) return alert('Buka menu browser, lalu pilih "Instal aplikasi".');
    const event = installEvent;
    installEvent = null;
    await event.prompt();
});
```

Versi lengkapnya (popup dan petunjuk iPhone) ada di `public/js/login.js`.

### 7.5 Cara memeriksa

1. Buka `http://localhost:8001/login` di Chrome.
2. Tekan **F12**, buka tab **Application**, lihat **Manifest** dan **Service workers**.
3. Klik **Download Aplikasi**.

Di HP, pemasangan **wajib lewat HTTPS**, misalnya setelah aplikasi dipasang di hosting yang punya SSL.

---

## 8. Menjalankan, menguji, dan memakai sungguhan

### Menjalankan sehari-hari (tiga terminal)

```powershell
php artisan serve --port=8001
php artisan queue:work
php artisan schedule:work
```

### Menguji

```powershell
php artisan test
```

Coba manual: login tiap peran, tambah siswa, daftar wajah, absen di kiosk, ajukan izin, hitung gaji. Coba juga membuka menu yang tidak boleh, hasilnya harus ditolak (403).

`ATTENDANCE_SCHEDULE=false` di `.env` mematikan jadwal untuk uji coba. **Ubah ke `true`** saat dipakai sungguhan.

### Sebelum dipakai sungguhan

- [ ] `APP_ENV=production` dan `APP_DEBUG=false`
- [ ] `ATTENDANCE_SCHEDULE=true`
- [ ] Hapus atau ganti akun contoh dan password-nya
- [ ] Pasang HTTPS
- [ ] Jalankan `queue:work` sebagai layanan, dan jadwalkan `php artisan schedule:run` tiap menit
- [ ] Cadangkan database, folder `storage/app/private`, dan `APP_KEY`
- [ ] Minta persetujuan orang tua untuk data wajah (UU PDP) dan sediakan absen manual

**Jangan mengganti `APP_KEY`** setelah ada data wajah atau foto, karena datanya tidak bisa dibaca lagi.

### Keterbatasan

- Belum ada pemeriksaan keaslian wajah, jadi foto orang bisa lolos. Tetap siapkan petugas di kiosk.
- Lokasi laptop tanpa GPS bisa meleset jauh.
- WhatsApp masih simulasi sampai penyedia diisi.
