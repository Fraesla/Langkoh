<?php

namespace Database\Seeders;

use App\Models\AttendanceSetting;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /** Data contoh. Password sama semua, jadi hanya untuk komputer lokal. */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Seeder contoh hanya boleh dijalankan di lingkungan lokal.');
        }

        $users = [];
        foreach (['admin' => 'Administrator', 'kepala' => 'Kepala Sekolah', 'guru' => 'Wali Kelas Contoh', 'kiosk' => 'Kiosk Gerbang'] as $role => $name) {
            $users[$role] = User::firstOrCreate(
                ['email' => "$role@langkoh.test"],
                ['name' => $name, 'password' => 'password', 'role' => $role],
            );
        }

        $class = SchoolClass::firstOrCreate(
            ['name' => 'X IPA 1'],
            ['grade' => 10, 'homeroom_teacher_id' => $users['guru']->id],
        );

        foreach (['1001' => 'Siswa Contoh Satu', '1002' => 'Siswa Contoh Dua'] as $nis => $name) {
            Student::firstOrCreate(['nis' => (string) $nis], ['name' => $name, 'school_class_id' => $class->id]);
        }

        AttendanceSetting::current();
    }
}
