<?php

namespace App\Services;

use App\Jobs\NotifyParent;
use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\Holiday;
use App\Models\Student;

/** Aturan pencatatan datang dan pulang siswa, dipakai oleh scan wajah, kartu QR, dan wali kelas. */
class StudentAttendance
{
    /** @return array{0: string, 1: int} pesan dan kode HTTP */
    public function record(Student $student, array $data = [], ?string $photo = null, ?float $distance = null): array
    {
        $scheduled = config('attendance.schedule_enabled');
        $setting = AttendanceSetting::current();
        $now = now();
        $time = $now->format('H:i:s');

        if ($scheduled && ! Holiday::isSchoolDay($now)) {
            return ['Hari ini bukan hari sekolah.', 422];
        }
        if ($scheduled && $time < $setting->check_in_start) {
            return ['Absensi belum dibuka.', 422];
        }

        $attendance = Attendance::firstOrNew(['student_id' => $student->id, 'date' => $now->toDateString()]);

        if (! $attendance->check_in_at) {
            if ($scheduled && $time >= $setting->check_out_start) {
                return ['Jam masuk sudah lewat, hubungi petugas.', 422];
            }

            $status = $scheduled && $time > $setting->late_after ? 'terlambat' : 'hadir';
            $attendance->fill(['check_in_at' => $time, 'status' => $status, 'distance' => $distance,
                'check_in_lat' => $data['latitude'] ?? null, 'check_in_lng' => $data['longitude'] ?? null])->save();
            $this->saveProof($attendance, 'in', $photo);
            NotifyParent::dispatch($student->id, "datang pukul $time, status $status", 'datang');

            return ["Salamaik datang! Absen masuk berhasil ($status).", 200];
        }

        if (! $attendance->check_out_at && (! $scheduled || $time >= $setting->check_out_start)) {
            $attendance->update(['check_out_at' => $time,
                'check_out_lat' => $data['latitude'] ?? null, 'check_out_lng' => $data['longitude'] ?? null]);
            $this->saveProof($attendance, 'out', $photo);
            NotifyParent::dispatch($student->id, "pulang pukul $time", 'pulang');

            return ['Elok-elok di jalan! Absen pulang berhasil.', 200];
        }

        return ['Anda sudah absen.', 200];
    }

    private function saveProof(Attendance $attendance, string $type, ?string $photo): void
    {
        if ($photo) {
            Photo::put($attendance->proofPath($type), $photo);
        }
    }
}
