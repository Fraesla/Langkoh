<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jalankan "php artisan schedule:work" agar jadwal ini aktif
Schedule::command('absensi:alpa')->dailyAt('15:00');
Schedule::command('absensi:belum-hadir')->everyFiveMinutes();
