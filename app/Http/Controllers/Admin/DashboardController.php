<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\Holiday;
use App\Models\Message;
use App\Models\StaffAttendance;
use App\Models\StaffLeave;
use App\Models\Student;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $students = Student::visibleTo($user)->where('is_active', true);
        $todayDate = today()->toDateString();

        $data = [
            'totalStudents' => (clone $students)->count(),
            'today' => Attendance::where('date', $todayDate)->whereIn('student_id', (clone $students)->select('id'))
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'missing' => (clone $students)->with('schoolClass')
                ->whereDoesntHave('attendances', fn ($q) => $q->where('date', $todayDate))->orderBy('name')->limit(30)->get(),
            'frequentAbsent' => (clone $students)->with('schoolClass')
                ->withCount(['attendances as alpa_count' => fn ($q) => $q->where('status', 'alpa')
                    ->where('date', '>=', today()->startOfMonth()->toDateString())])
                ->get()->where('alpa_count', '>=', 3)->sortByDesc('alpa_count'),
        ];

        $setting = AttendanceSetting::current();
        // Jadwal hari ini untuk garis waktu
        $data['points'] = [
            [$setting->check_in_start, 'Absen siswa dibuka'],
            [$setting->staff_in, 'Guru masuk'],
            [$setting->late_after, 'Batas terlambat siswa'],
            [$setting->check_out_start, 'Siswa pulang'],
            [$setting->staff_out, 'Guru pulang'],
            ['15:00:00', 'Tandai alpa'],
        ];
        $data['schoolDay'] = Holiday::isSchoolDay(today());

        $data['activities'] = Attendance::with('student.schoolClass')->where('date', $todayDate)
            ->whereIn('student_id', (clone $students)->select('id'))->get()
            ->flatMap(fn (Attendance $a) => array_filter([
                $a->check_in_at ? ['time' => $a->check_in_at, 'student' => $a->student, 'label' => 'Datang'] : null,
                $a->check_out_at ? ['time' => $a->check_out_at, 'student' => $a->student, 'label' => 'Pulang'] : null,
            ]))->sortByDesc('time')->take(8)->values();

        if ($user->hasRole('admin', 'kepala')) {
            $data['staffTotal'] = User::where('role', 'guru')->count();
            $data['staffToday'] = StaffAttendance::where('date', $todayDate)->whereIn('user_id', User::where('role', 'guru')->select('id'))->whereIn('status', ['hadir', 'terlambat'])->count();
            $data['pendingLeaves'] = StaffLeave::where('status', 'menunggu')->count();
            $data['failedMessages'] = Message::where('status', 'gagal')->count();
        }

        if ($user->hasRole('guru')) {
            $data['mine'] = StaffAttendance::where('user_id', $user->id)->where('date', $todayDate)->first();
            $data['lessons'] = TeachingSchedule::with('schoolClass')->where('user_id', $user->id)
                ->where('day', now()->dayOfWeekIso)->orderBy('start')->get();
        }

        return view('admin.dashboard', $data);
    }
}
