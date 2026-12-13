<?php

namespace App\Console\Commands;

use App\Jobs\NotifyParent;
use App\Models\AttendanceSetting;
use App\Models\Holiday;
use App\Models\Message;
use App\Models\Student;
use Illuminate\Console\Command;

class NotifyMissing extends Command
{
    protected $signature = 'absensi:belum-hadir';

    protected $description = 'Beri tahu orang tua siswa yang belum tercatat hadir setelah batas jam masuk';

    public function handle(): int
    {
        $setting = AttendanceSetting::current();
        $time = now()->format('H:i:s');

        if (! config('attendance.schedule_enabled') || ! Holiday::isSchoolDay(today())
            || $time <= $setting->late_after || $time >= $setting->check_out_start) {
            return self::SUCCESS;
        }

        $notified = Message::where('type', 'belum_hadir')->where('created_at', '>=', today())->pluck('student_id');
        $students = Student::where('is_active', true)->whereNotIn('id', $notified)
            ->whereDoesntHave('attendances', fn ($q) => $q->where('date', today()->toDateString()));

        foreach ($students->lazyById() as $student) {
            NotifyParent::dispatch($student->id, 'belum tercatat hadir sampai batas jam masuk', 'belum_hadir');
        }

        return self::SUCCESS;
    }
}
