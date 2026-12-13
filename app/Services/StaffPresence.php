<?php

namespace App\Services;

use App\Models\AttendanceSetting;
use App\Models\Holiday;
use App\Models\TeacherShift;
use Illuminate\Support\Carbon;

/** Jam kerja guru dan perhitungan terlambat, pulang cepat, dan lembur. */
class StaffPresence
{
    /** Shift khusus guru pada hari itu; jika tidak ada, pakai jam kerja umum. */
    public static function shift(int $userId, string $date): array
    {
        $shift = TeacherShift::where('user_id', $userId)->where('day', Carbon::parse($date)->dayOfWeekIso)->first();
        $setting = AttendanceSetting::current();

        return [
            'start'   => $shift?->start ?? $setting->staff_in,
            'end'     => $shift?->end ?? $setting->staff_out,
            // Hari yang punya shift dianggap hari kerja walau bukan hari sekolah
            'workday' => $shift !== null || Holiday::isSchoolDay(Carbon::parse($date)),
        ];
    }

    /** Status dan menit terlambat / pulang cepat / lembur dari jam datang dan pulang. */
    public static function measure(int $userId, string $date, ?string $in, ?string $out): array
    {
        $shift = self::shift($userId, $date);
        $minutes = fn (string $a, string $b) => max(0, intdiv(strtotime($b) - strtotime($a), 60));

        $late = $in && $shift['workday'] ? $minutes($shift['start'], $in) : 0;

        return [
            'status'           => $late > 0 ? 'terlambat' : 'hadir',
            'late_minutes'     => $late,
            'early_minutes'    => $out && $shift['workday'] ? $minutes($out, $shift['end']) : 0,
            // Di hari libur seluruh waktu kerja dihitung lembur
            'overtime_minutes' => $out && $in ? $minutes($shift['workday'] ? $shift['end'] : $in, $out) : 0,
        ];
    }
}
