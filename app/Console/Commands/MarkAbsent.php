<?php

namespace App\Console\Commands;

use App\Jobs\NotifyParent;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\User;
use Illuminate\Console\Command;

class MarkAbsent extends Command
{
    protected $signature = 'absensi:alpa';

    protected $description = 'Tandai ALPA siswa aktif yang belum punya catatan absensi hari ini';

    public function handle(): int
    {
        if (! config('attendance.schedule_enabled')) {
            $this->info('Jadwal absen sedang dimatikan.');

            return self::SUCCESS;
        }

        if (! Holiday::isSchoolDay(today())) {
            $this->info('Bukan hari sekolah.');

            return self::SUCCESS;
        }

        $count = 0;
        foreach (Student::where('is_active', true)->lazyById() as $student) {
            $attendance = Attendance::firstOrCreate(
                ['student_id' => $student->id, 'date' => today()->toDateString()],
                ['status' => 'alpa'],
            );

            if ($attendance->wasRecentlyCreated) {
                NotifyParent::dispatch($student->id, 'tidak hadir tanpa keterangan hari ini', 'alpa');
                $count++;
            }
        }

        foreach (User::whereIn('role', User::STAFF)->pluck('id') as $userId) {
            StaffAttendance::firstOrCreate(['user_id' => $userId, 'date' => today()->toDateString()], ['status' => 'alpa']);
        }

        $this->info("$count siswa ditandai alpa.");

        return self::SUCCESS;
    }
}
