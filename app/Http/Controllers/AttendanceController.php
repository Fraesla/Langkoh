<?php

namespace App\Http\Controllers;

use App\Models\AttendanceSetting;
use App\Models\FaceDescriptor;
use App\Models\Holiday;
use App\Models\ScanLog;
use App\Models\Student;
use App\Services\FaceMatcher;
use App\Services\Location;
use App\Services\Photo;
use App\Services\StudentAttendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class AttendanceController extends Controller
{
    public function kiosk()
    {
        return view('kiosk');
    }

    /** Halaman siswa untuk uji coba; hanya bisa dibuka lewat tautan bertanda tangan dari hasil scan. */
    public function student(Student $student)
    {
        abort_if(config('attendance.schedule_enabled'), 404);

        return view('student', [
            'points' => AttendanceSetting::current()->studentPoints(),
            'student' => $student->load('schoolClass'),
            'attendances' => $student->attendances()->latest('date')->take(30)->get(),
        ]);
    }

    /** Scan wajah */
    public function scan(Request $request, FaceMatcher $matcher, StudentAttendance $attendance)
    {
        $data = $request->validate([
            'descriptor'   => ['required', 'array', 'list', 'size:128'],
            'descriptor.*' => ['required', 'numeric'],
            'photo'        => ['nullable', ...Photo::RULES],
        ] + Location::RULES);

        if ($problem = $this->blocked($data)) {
            return $this->reply($problem, 422);
        }
        $photo = isset($data['photo']) ? Photo::decode($data['photo']) : null;

        ['student_id' => $id, 'distance' => $distance] = $matcher->match($data['descriptor']);
        $this->log($request, $id, $id ? 'cocok' : 'tidak_dikenali', $distance);

        if (! $id) {
            return $this->reply(FaceDescriptor::exists()
                ? 'Wajah tidak dikenali.'
                : 'Belum ada wajah terdaftar. Daftarkan dulu lewat menu Siswa.', 404);
        }

        $student = Student::findOrFail($id);
        [$message, $code] = $attendance->record($student, $data, $photo, $distance);

        return $this->reply($message, $code, $student);
    }

    /** Scan kartu QR siswa */
    public function qr(Request $request, StudentAttendance $attendance)
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:40'],
            'photo' => ['nullable', ...Photo::RULES],
        ] + Location::RULES);

        if ($problem = $this->blocked($data)) {
            return $this->reply($problem, 422);
        }
        $photo = isset($data['photo']) ? Photo::decode($data['photo']) : null;

        $student = Student::where('is_active', true)->where('qr_token', $data['token'])->first();
        $this->log($request, $student?->id, $student ? 'qr' : 'qr_tidak_dikenali');

        if (! $student) {
            return $this->reply('Kartu QR tidak dikenali.', 404);
        }

        [$message, $code] = $attendance->record($student, $data, $photo);

        return $this->reply($message, $code, $student);
    }

    private function blocked(array $data): ?string
    {
        if (config('attendance.schedule_enabled') && ! Holiday::isSchoolDay(now())) {
            return 'Hari ini bukan hari sekolah.';
        }

        return Location::problem($data);
    }

    private function log(Request $request, ?int $studentId, string $result, ?float $distance = null): void
    {
        ScanLog::create(['student_id' => $studentId, 'result' => $result, 'distance' => $distance, 'ip_address' => $request->ip()]);
    }

    private function reply(string $message, int $code, ?Student $student = null)
    {
        // Mode uji coba: setelah dikenali, kiosk membuka halaman siswa tersebut
        $redirect = $student && ! config('attendance.schedule_enabled')
            ? URL::temporarySignedRoute('student.dashboard', now()->addMinutes(10), ['student' => $student])
            : null;

        return response()->json(['message' => $message, 'name' => $student?->name, 'redirect' => $redirect], $code);
    }
}
