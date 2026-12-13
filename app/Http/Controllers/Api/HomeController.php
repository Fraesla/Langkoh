<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** Jam server dan titik garis waktu; dipakai halaman depan sebelum login. */
    public function schedule()
    {
        return [
            'seconds' => (int) now()->secondsSinceMidnight(),
            'date'    => now()->toDateString(),
            'points'  => collect(AttendanceSetting::current()->studentPoints())
                ->map(fn ($p) => ['time' => substr($p[0], 0, 5), 'label' => $p[1]])->values(),
        ];
    }

    public function dashboard(Request $request)
    {
        $students = Student::visibleTo($request->user())->where('is_active', true);
        $today = Attendance::where('date', today()->toDateString())->whereIn('student_id', (clone $students)->select('id'))
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $teachers = User::where('role', 'guru');

        return [
            'students' => $students->count(),
            'today'    => collect(Attendance::STATUSES)->mapWithKeys(fn ($s) => [$s => (int) ($today[$s] ?? 0)]),
            'teachers' => $request->user()->hasRole('admin', 'kepala') ? [
                'total'   => (clone $teachers)->count(),
                'present' => StaffAttendance::where('date', today()->toDateString())->whereIn('status', ['hadir', 'terlambat'])
                    ->whereIn('user_id', $teachers->select('id'))->count(),
            ] : null,
        ];
    }
}
