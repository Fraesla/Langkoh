<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StaffController;
use App\Models\AttendanceSetting;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home', ['points' => AttendanceSetting::current()->studentPoints()]))->name('home');

// Autentikasi
Route::get('/login', fn () => view('login', ['points' => AttendanceSetting::current()->studentPoints()]))->middleware('guest')->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:5,1']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Kiosk absensi siswa
Route::middleware(['auth', 'role:kiosk,admin'])->group(function () {
    Route::get('/kiosk', [AttendanceController::class, 'kiosk'])->name('kiosk');
    Route::post('/kiosk/scan', [AttendanceController::class, 'scan'])->middleware('throttle:60,1')->name('kiosk.scan');
    Route::post('/kiosk/qr', [AttendanceController::class, 'qr'])->middleware('throttle:60,1')->name('kiosk.qr');
    Route::get('/kiosk/siswa/{student}', [AttendanceController::class, 'student'])->middleware('signed')->name('student.dashboard');
});

// Milik pegawai sendiri
Route::middleware(['auth', 'role:guru'])->prefix('saya')->name('me.')->group(function () {
    Route::get('/presensi', [StaffController::class, 'presence'])->name('presence');
    Route::post('/presensi', [StaffController::class, 'record'])->middleware('throttle:20,1')->name('presence.record');
    Route::get('/izin', [StaffController::class, 'leaves'])->name('leaves');
    Route::post('/izin', [StaffController::class, 'storeLeave'])->name('leaves.store');
    Route::get('/slip', [StaffController::class, 'payslips'])->name('payslips');
});

Route::middleware(['auth', 'role:admin,guru,kepala'])->group(function () {
    Route::get('/slip/{payslip}', [StaffController::class, 'slip'])->name('slip');
    Route::get('/izin-pegawai/{leave}/lampiran', [StaffController::class, 'attachment'])->name('staff.attachment');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin,guru,kepala'])->group(function () {
    Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');
    Route::get('/absensi', [Admin\ReportController::class, 'index'])->name('attendance.index');
    Route::get('/absensi/export', [Admin\ReportController::class, 'export'])->name('attendance.export');
    Route::get('/absensi/{attendance}/bukti/{type}', [Admin\ReportController::class, 'proof'])->whereIn('type', ['in', 'out'])->name('attendance.proof');
    Route::get('/laporan/siswa', [Admin\ReportController::class, 'summary'])->name('reports.students');
    Route::get('/laporan/siswa/export', [Admin\ReportController::class, 'summaryExport'])->name('reports.students.export');

    // Admin dan wali kelas
    Route::middleware('role:admin,guru')->group(function () {
        Route::post('/absensi', [Admin\ReportController::class, 'store'])->name('attendance.store');
        Route::post('/absensi/{student}/catat', [Admin\ReportController::class, 'mark'])->name('attendance.mark');
        Route::get('/izin', [Admin\LeaveController::class, 'index'])->name('leaves.index');
        Route::post('/izin', [Admin\LeaveController::class, 'store'])->name('leaves.store');
        Route::patch('/izin/{leave}', [Admin\LeaveController::class, 'decide'])->name('leaves.decide');
        Route::get('/izin/{leave}/lampiran', [Admin\LeaveController::class, 'attachment'])->name('leaves.attachment');
    });

    // Admin dan kepala sekolah
    Route::middleware('role:admin,kepala')->group(function () {
        Route::get('/presensi-guru', [Admin\TeacherAttendanceController::class, 'index'])->name('staff.index');
        Route::get('/presensi-guru/export', [Admin\TeacherAttendanceController::class, 'export'])->name('staff.export');
        Route::get('/presensi-guru/{record}/bukti/{type}', [Admin\TeacherAttendanceController::class, 'proof'])->whereIn('type', ['in', 'out'])->name('staff.proof');
        Route::patch('/izin-pegawai/{leave}', [Admin\TeacherAttendanceController::class, 'decide'])->name('staff.leaves.decide');
        Route::get('/gaji', [Admin\PayrollController::class, 'index'])->name('payroll.index');
        Route::get('/gaji/export', [Admin\PayrollController::class, 'export'])->name('payroll.export');
    });

    // Pengesahan gaji hanya oleh kepala sekolah
    Route::post('/gaji/sahkan', [Admin\PayrollController::class, 'approve'])->middleware('role:kepala')->name('payroll.approve');

    // Khusus admin
    Route::middleware('role:admin')->group(function () {
        Route::post('/presensi-guru/koreksi', [Admin\TeacherAttendanceController::class, 'correct'])->name('staff.correct');
        Route::post('/gaji/hitung', [Admin\PayrollController::class, 'generate'])->name('payroll.generate');
        Route::patch('/gaji/{payslip}', [Admin\PayrollController::class, 'update'])->name('payroll.update');

        Route::get('/jadwal', [Admin\ScheduleController::class, 'index'])->name('schedules.index');
        Route::post('/jadwal/shift', [Admin\ScheduleController::class, 'storeShift'])->name('schedules.shift.store');
        Route::delete('/jadwal/shift/{shift}', [Admin\ScheduleController::class, 'destroyShift'])->name('schedules.shift.destroy');
        Route::post('/jadwal/mengajar', [Admin\ScheduleController::class, 'storeLesson'])->name('schedules.lesson.store');
        Route::delete('/jadwal/mengajar/{lesson}', [Admin\ScheduleController::class, 'destroyLesson'])->name('schedules.lesson.destroy');

        Route::get('/pesan', [Admin\MessageController::class, 'index'])->name('messages.index');
        Route::post('/pesan/pengumuman', [Admin\MessageController::class, 'announce'])->name('messages.announce');
        Route::post('/pesan/{message}/kirim-ulang', [Admin\MessageController::class, 'resend'])->name('messages.resend');

        Route::resource('kelas', Admin\ClassController::class)->names('classes')->parameters(['kelas' => 'class'])->only(['index', 'store', 'update', 'destroy']);

        Route::get('/siswa/kartu', [Admin\StudentController::class, 'cards'])->name('students.cards');
        Route::get('/siswa/contoh-impor', [Admin\StudentController::class, 'template'])->name('students.template');
        Route::post('/siswa/impor', [Admin\StudentController::class, 'import'])->name('students.import');
        Route::resource('siswa', Admin\StudentController::class)->names('students')->parameters(['siswa' => 'student'])->except(['show', 'destroy']);
        Route::get('/siswa/{student}/foto', [Admin\StudentController::class, 'photo'])->name('students.photo');
        Route::post('/siswa/{student}/qr-baru', [Admin\StudentController::class, 'renewQr'])->name('students.qr');
        Route::get('/siswa/{student}/wajah', [Admin\FaceController::class, 'show'])->name('students.face');
        Route::post('/siswa/{student}/wajah', [Admin\FaceController::class, 'store'])->name('students.face.store');
        Route::delete('/siswa/{student}/wajah', [Admin\FaceController::class, 'destroy'])->name('students.face.destroy');
        Route::get('/siswa/{student}/wajah/foto/{number}', [Admin\FaceController::class, 'photo'])->whereNumber('number')->name('students.face.photo');

        Route::resource('guru', Admin\TeacherController::class)->names('teachers')->parameters(['guru' => 'user'])->only(['index', 'store', 'edit', 'update', 'destroy']);

        Route::get('/akun/contoh-impor', [Admin\UserController::class, 'template'])->name('users.template');
        Route::post('/akun/impor', [Admin\UserController::class, 'import'])->name('users.import');
        Route::resource('akun', Admin\UserController::class)->names('users')->parameters(['akun' => 'user'])->only(['index', 'store', 'edit', 'update', 'destroy']);

        Route::get('/pengaturan', [Admin\SettingController::class, 'index'])->name('settings.index');
        Route::put('/pengaturan', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::post('/libur', [Admin\SettingController::class, 'storeHoliday'])->name('holidays.store');
        Route::delete('/libur/{holiday}', [Admin\SettingController::class, 'destroyHoliday'])->name('holidays.destroy');
    });
});
