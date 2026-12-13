<?php

use App\Http\Controllers\Api;
use App\Http\Controllers\AttendanceController;
use Illuminate\Support\Facades\Route;

/* API untuk aplikasi Android (Flutter). Autentikasi memakai token Sanctum. */
Route::name('api.')->group(function () {
    Route::get('/jadwal', [Api\HomeController::class, 'schedule']);
    Route::post('/login', [Api\AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [Api\AuthController::class, 'me']);
        Route::post('/logout', [Api\AuthController::class, 'logout']);
        Route::get('/dashboard', [Api\HomeController::class, 'dashboard'])->middleware('role:admin,guru,kepala');

        // Guru: presensi, izin, dan slip gaji sendiri
        Route::middleware('role:guru')->group(function () {
            Route::get('/presensi', [Api\StaffController::class, 'presence']);
            Route::post('/presensi', [Api\StaffController::class, 'record'])->middleware('throttle:20,1');
            Route::get('/izin', [Api\StaffController::class, 'leaves']);
            Route::post('/izin', [Api\StaffController::class, 'storeLeave']);
            Route::get('/slip', [Api\StaffController::class, 'payslips']);
        });

        Route::middleware('role:admin,guru')->group(function () {
            Route::get('/absensi', [Api\AttendanceController::class, 'index']);
            Route::post('/absensi', [Api\AttendanceController::class, 'store']);
        });

        Route::middleware('role:admin')->group(function () {
            Route::get('/guru', [Api\TeacherController::class, 'index']);
            Route::post('/guru', [Api\TeacherController::class, 'store']);
            Route::put('/guru/{user}', [Api\TeacherController::class, 'update']);
            Route::delete('/guru/{user}', [Api\TeacherController::class, 'destroy']);
            Route::get('/siswa', [Api\StudentController::class, 'index']);
            Route::post('/siswa', [Api\StudentController::class, 'store']);
            Route::put('/siswa/{student}', [Api\StudentController::class, 'update']);
        });

        // Scan kartu QR siswa
        Route::post('/kiosk/qr', [AttendanceController::class, 'qr'])->middleware(['role:kiosk,admin', 'throttle:60,1']);
    });
});
