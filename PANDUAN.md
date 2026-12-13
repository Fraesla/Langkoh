# Panduan Membuat Sendiri Aplikasi Absensi (Laravel + MySQL + Flutter)

Panduan ini untuk belajar membuat versi sederhana Langkoh dari nol: login, data siswa, dan aplikasi HP yang mengambil data dari server. Fitur lain ditambahkan dengan pola yang sama.

> Contoh kode di bagian B sampai D belum dijalankan sebagai satu proyek utuh. Kalau ada error, baca pesannya, biasanya menunjuk nama file dan barisnya.

```
HP (Flutter)  --API-->  Laravel (PHP)  -->  MySQL  <--  phpMyAdmin (melihat isi database)
Browser (web) ------->       ^
```

- **Server aplikasi** adalah Laravel.
- **Database** adalah MySQL.
- **phpMyAdmin** hanya alat untuk mengelola database.
- Aplikasi HP **tidak boleh** langsung ke database. Selalu lewat API Laravel.

---

## A. Memindahkan Langkoh yang sudah ada ke MySQL

Langkoh memakai SQLite. Data lama **tidak ikut pindah**, wajah harus didaftarkan ulang, dan pemindahan ini belum diuji di MySQL.

1. Salin folder proyek sebagai cadangan (termasuk file `.env`).
2. Di XAMPP Control Panel, klik **Start** pada Apache dan MySQL.
3. Buka `http://localhost/phpmyadmin`, klik **New**, buat database `langkoh` dengan collation `utf8mb4_unicode_ci`.
4. Ubah bagian database di `.env`:

   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=langkoh
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. Jalankan:

   ```powershell
   php artisan config:clear
   php artisan migrate --seed
   php artisan serve --port=8001
   ```

Jangan mengganti `APP_KEY` setelah ada data wajah atau foto, karena datanya dienkripsi dengan kunci itu.

---

## B. Server: proyek Laravel dari nol

### 1. Alat yang dipasang

| Alat | Untuk |
|---|---|
| XAMPP (PHP 8.2) | PHP, MySQL, phpMyAdmin |
| Composer | memasang Laravel dan paket PHP |
| VS Code | menulis kode |
| Git | dibutuhkan Flutter, dan untuk menyimpan riwayat kode |
| Flutter SDK + Android Studio | aplikasi HP |

### 2. Buat proyek

```powershell
composer create-project laravel/laravel langkoh_belajar "^12.0"
cd langkoh_belajar
```

Buat database `langkoh_belajar` di phpMyAdmin, lalu atur `.env` seperti langkah A4 (ganti `DB_DATABASE`).

### 3. Tabel siswa dan kolom peran

```powershell
php artisan make:model Student -m
php artisan make:migration add_role_to_users_table --table=users
```

Isi migration siswa (`database/migrations/..._create_students_table.php`):

```php
public function up(): void
{
    Schema::create('students', function (Blueprint $table) {
        $table->id();
        $table->string('nis', 30)->unique();
        $table->string('name', 100);
        $table->string('class_name', 30);
        $table->timestamps();
    });
}
```

Isi migration peran:

```php
public function up(): void
{
    Schema::table('users', fn (Blueprint $table) => $table->string('role', 20)->default('guru'));
}

public function down(): void
{
    Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
}
```

`app/Models/Student.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    protected $fillable = ['nis', 'name', 'class_name'];
}
```

Di `app/Models/User.php`, tambahkan `'role'` ke `$fillable`. Lalu:

```powershell
php artisan migrate
```

Tabelnya akan muncul di phpMyAdmin.

### 4. Buat akun admin

```powershell
php artisan tinker
```

```php
App\Models\User::create(['name' => 'Admin', 'email' => 'admin@sekolah.test', 'password' => 'GantiDenganPasswordKuat', 'role' => 'admin']);
exit
```

Password otomatis disimpan dalam bentuk acak (hash).

---

## C. API untuk aplikasi HP

```powershell
php artisan install:api
```

Di `app/Models/User.php`:

```php
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    // ...
}
```

```powershell
php artisan make:controller Api/AuthController
php artisan make:controller Api/StudentController
```

`app/Http/Controllers/Api/AuthController.php`:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        return ['token' => $user->createToken('hp', ['*'], now()->addDays(30))->plainTextToken, 'role' => $user->role];
    }
}
```

`app/Http/Controllers/Api/StudentController.php`:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function index()
    {
        return ['data' => Student::orderBy('name')->get()];
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        Student::create($request->validate([
            'nis'        => ['required', 'string', 'max:30', 'unique:students'],
            'name'       => ['required', 'string', 'max:100'],
            'class_name' => ['required', 'string', 'max:30'],
        ]));

        return response()->json(['message' => 'Siswa ditambahkan.'], 201);
    }
}
```

`routes/api.php`:

```php
<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StudentController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/siswa', [StudentController::class, 'index']);
    Route::post('/siswa', [StudentController::class, 'store']);
});
```

Jalankan server:

```powershell
php artisan serve --host=0.0.0.0 --port=8001
```

`--host=0.0.0.0` membuat server bisa dibuka semua perangkat di Wi-Fi yang sama. Pakai password yang kuat.

---

## D. Aplikasi HP dengan Flutter

```powershell
flutter create --platforms android langkoh_app
cd langkoh_app
flutter pub add http
```

Ganti isi `lib/main.dart`. Sesuaikan `server` dengan alamat IP PC Anda (lihat baris **IPv4** dari perintah `ipconfig`):

```dart
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

const server = 'http://192.168.1.10:8001/api';

void main() => runApp(const MaterialApp(home: Login()));

class Login extends StatefulWidget {
  const Login({super.key});

  @override
  State<Login> createState() => _LoginState();
}

class _LoginState extends State<Login> {
  final email = TextEditingController();
  final password = TextEditingController();

  Future<void> masuk() async {
    String pesan;
    try {
      final res = await http.post(
        Uri.parse('$server/login'),
        headers: {'Accept': 'application/json'},
        body: {'email': email.text.trim(), 'password': password.text},
      );
      final data = jsonDecode(res.body);
      if (res.statusCode == 200) {
        if (!mounted) return;
        Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => DaftarSiswa(data['token'])));
        return;
      }
      pesan = data['message'];
    } catch (_) {
      pesan = 'Server tidak bisa dihubungi.';
    }
    if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(pesan)));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Login')),
      body: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(children: [
          TextField(controller: email, decoration: const InputDecoration(labelText: 'Email')),
          TextField(controller: password, obscureText: true, decoration: const InputDecoration(labelText: 'Password')),
          const SizedBox(height: 20),
          FilledButton(onPressed: masuk, child: const Text('Masuk')),
        ]),
      ),
    );
  }
}

class DaftarSiswa extends StatefulWidget {
  const DaftarSiswa(this.token, {super.key});

  final String token;

  @override
  State<DaftarSiswa> createState() => _DaftarSiswaState();
}

class _DaftarSiswaState extends State<DaftarSiswa> {
  late final Future<List<dynamic>> siswa = ambil();

  Future<List<dynamic>> ambil() async {
    final res = await http.get(
      Uri.parse('$server/siswa'),
      headers: {'Accept': 'application/json', 'Authorization': 'Bearer ${widget.token}'},
    );
    if (res.statusCode != 200) throw Exception('Gagal mengambil data');
    return jsonDecode(res.body)['data'];
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Data Siswa')),
      body: FutureBuilder<List<dynamic>>(
        future: siswa,
        builder: (context, snapshot) {
          if (snapshot.hasError) return Center(child: Text('${snapshot.error}'));
          if (!snapshot.hasData) return const Center(child: CircularProgressIndicator());
          return ListView(children: [
            for (final s in snapshot.data!)
              ListTile(title: Text(s['name']), subtitle: Text('${s['nis']} - ${s['class_name']}')),
          ]);
        },
      ),
    );
  }
}
```

Di `android/app/src/main/AndroidManifest.xml`, tambahkan izin internet di atas `<application` dan izinkan HTTP biasa untuk uji di jaringan sendiri:

```xml
<uses-permission android:name="android.permission.INTERNET"/>
<application android:usesCleartextTraffic="true" ...>
```

Coba di HP lewat kabel USB (aktifkan **USB debugging**), atau buat APK:

```powershell
flutter run
flutter build apk --release
```

APK ada di `build\app\outputs\flutter-apk\app-release.apk`.

Kalau HP tidak bisa terhubung: pastikan HP dan PC satu Wi-Fi, server dijalankan dengan `--host=0.0.0.0`, dan Windows Firewall mengizinkan PHP di jaringan **Private**.

---

## E. Urutan menambah fitur

Pola tiap fitur selalu sama: **migration → model → controller → route → tampilan**. Selesaikan dan coba satu per satu.

1. Kelas dan wali kelas
2. Absensi manual, lalu kartu QR
3. Presensi guru dengan foto dan lokasi
4. Izin, laporan, gaji
5. Scan wajah dan WhatsApp (paling sulit, kerjakan terakhir)

| Bagian | Tabel di Langkoh |
|---|---|
| Akun | `users` |
| Siswa | `school_classes`, `students`, `attendances`, `leave_requests` |
| Wajah | `face_descriptors`, `scan_logs` |
| Guru | `staff_attendances`, `attendance_changes`, `staff_leaves`, `teacher_shifts`, `teaching_schedules`, `payslips` |
| Lainnya | `attendance_settings`, `holidays`, `messages`, `personal_access_tokens` |

Untuk contoh yang lebih lengkap, baca kode Langkoh: `database/migrations`, `app/Services`, `routes`, dan proyek Flutter `langkoh_flutter/lib`.

Data wajah, foto, dan nomor HP orang tua adalah data pribadi (UU PDP). Minta persetujuan orang tua, simpan terenkripsi, dan pakai HTTPS saat dipakai sungguhan.
