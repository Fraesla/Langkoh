<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Csv;
use App\Services\Photo;
use App\Services\StudentAttendance;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $date = $this->date($request, 'date');

        $students = $this->students($request)
            ->where('is_active', true)
            ->with(['schoolClass', 'attendances' => fn ($q) => $q->where('date', $date)])
            ->orderBy('name')->get();

        return view('admin.attendance.index', ['students' => $students, 'classes' => $this->classes($request), 'date' => $date]);
    }

    /** Absen manual, mis. untuk siswa yang tidak mau didata wajahnya atau kamera bermasalah */
    public function store(Request $request)
    {
        $this->setStatus($request);

        return back()->with('success', 'Absensi diperbarui.');
    }

    protected function setStatus(Request $request): void
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer'],
            'date'       => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'status'     => ['required', Rule::in(Attendance::STATUSES)],
        ]);

        $this->authorizeStudent($request, $data['student_id']);

        Attendance::updateOrCreate(
            ['student_id' => $data['student_id'], 'date' => $data['date']],
            ['status' => $data['status']],
        );
    }

    /** Wali kelas mencatat datang atau pulang saat ini juga (dari HP atau tablet) */
    public function mark(Request $request, Student $student, StudentAttendance $attendance)
    {
        $this->authorizeStudent($request, $student->id);
        abort_unless($student->is_active, 422);

        [$message, $code] = $attendance->record($student);

        return back()->with($code === 200 ? 'success' : 'error', "{$student->name}: $message");
    }

    /** Rekap per siswa untuk satu periode */
    public function summary(Request $request)
    {
        [$from, $to, $rows] = $this->summaryRows($request);

        return view('admin.reports.students', ['from' => $from, 'to' => $to, 'rows' => $rows, 'classes' => $this->classes($request)]);
    }

    public function summaryExport(Request $request)
    {
        [$from, $to, $rows] = $this->summaryRows($request);

        return Csv::download("rekap_siswa_{$from}_{$to}.csv",
            ['NIS', 'Nama', 'Kelas', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa'],
            $rows->map(fn ($s) => [$s->nis, $s->name, $s->schoolClass->name, ...array_values($s->totals)]));
    }

    public function export(Request $request)
    {
        $from = $this->date($request, 'from');
        $to = $this->date($request, 'to');

        $query = Attendance::with('student.schoolClass')
            ->whereIn('student_id', $this->students($request)->select('id'))
            ->whereBetween('date', [$from, $to])
            ->orderBy('date')->orderBy('student_id');

        return Csv::download("absensi_{$from}_{$to}.csv", ['Tanggal', 'NIS', 'Nama', 'Kelas', 'Masuk', 'Pulang', 'Status'],
            $query->lazy()->map(fn ($a) => [$a->date, $a->student->nis, $a->student->name, $a->student->schoolClass->name,
                $a->check_in_at, $a->check_out_at, $a->status]));
    }

    public function proof(Request $request, Attendance $attendance, string $type)
    {
        $this->authorizeStudent($request, $attendance->student_id);

        return Photo::response($attendance->proofPath($type));
    }

    private function summaryRows(Request $request): array
    {
        $from = $request->validate(['from' => ['nullable', 'date_format:Y-m-d']])['from'] ?? today()->startOfMonth()->toDateString();
        $to = $this->date($request, 'to');

        $rows = $this->students($request)->where('is_active', true)
            ->with(['schoolClass', 'attendances' => fn ($q) => $q->whereBetween('date', [$from, $to])])
            ->orderBy('name')->get()
            ->each(function (Student $student) {
                $counts = $student->attendances->countBy('status');
                $student->totals = collect(Attendance::STATUSES)->mapWithKeys(fn ($s) => [$s => $counts[$s] ?? 0])->all();
            });

        return [$from, $to, $rows];
    }

    private function classes(Request $request)
    {
        return SchoolClass::when(! $request->user()->hasRole('admin', 'kepala'),
            fn ($q) => $q->where('homeroom_teacher_id', $request->user()->id))->orderBy('name')->get();
    }

    protected function students(Request $request)
    {
        return Student::visibleTo($request->user())
            ->when($request->integer('class_id'), fn ($q, $id) => $q->where('school_class_id', $id));
    }

    private function authorizeStudent(Request $request, int|string $studentId): void
    {
        abort_unless(Student::visibleTo($request->user())->whereKey($studentId)->exists(), 403);
    }

    protected function date(Request $request, string $key): string
    {
        return $request->validate([$key => ['nullable', 'date_format:Y-m-d']])[$key] ?? today()->toDateString();
    }
}
