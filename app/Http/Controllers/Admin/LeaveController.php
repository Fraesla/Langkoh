<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\Student;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LeaveController extends Controller
{
    public function index(Request $request)
    {
        $students = Student::visibleTo($request->user());

        return view('admin.leaves.index', [
            'leaves'   => LeaveRequest::with('student.schoolClass')
                ->whereIn('student_id', (clone $students)->select('id'))
                ->latest()->paginate(20),
            'students' => $students->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer'],
            'type'       => ['required', 'in:izin,sakit'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date'   => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'reason'     => ['required', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        $this->authorizeStudent($request, $data['student_id']);

        if (CarbonPeriod::create($data['start_date'], $data['end_date'])->count() > 30) {
            throw ValidationException::withMessages(['end_date' => 'Maksimal 30 hari per pengajuan.']);
        }

        // Disk "local" bersifat privat, lampiran tidak bisa dibuka lewat URL publik
        $data['attachment'] = $request->file('attachment')?->store('leave-attachments', 'local');

        LeaveRequest::create($data);

        return back()->with('success', 'Pengajuan disimpan.');
    }

    public function decide(Request $request, LeaveRequest $leave)
    {
        $status = $request->validate(['status' => ['required', 'in:disetujui,ditolak']])['status'];

        $this->authorizeStudent($request, $leave->student_id);
        abort_unless($leave->status === 'menunggu', 422, 'Pengajuan sudah diproses.');

        DB::transaction(function () use ($request, $leave, $status) {
            $leave->update(['status' => $status, 'approved_by' => $request->user()->id]);

            if ($status !== 'disetujui') {
                return;
            }

            foreach (CarbonPeriod::create($leave->start_date, $leave->end_date) as $date) {
                if (! Holiday::isSchoolDay($date)) {
                    continue;
                }
                $attendance = Attendance::firstOrNew(['student_id' => $leave->student_id, 'date' => $date->toDateString()]);

                // Siswa yang ternyata hadir tidak ditimpa
                if (! $attendance->check_in_at) {
                    $attendance->fill(['status' => $leave->type])->save();
                }
            }
        });

        return back()->with('success', "Pengajuan $status.");
    }

    public function attachment(Request $request, LeaveRequest $leave)
    {
        $this->authorizeStudent($request, $leave->student_id);
        abort_unless($leave->attachment && Storage::disk('local')->exists($leave->attachment), 404);

        return Storage::disk('local')->download($leave->attachment);
    }

    private function authorizeStudent(Request $request, int|string $studentId): void
    {
        abort_unless(Student::visibleTo($request->user())->whereKey($studentId)->exists(), 403);
    }
}
