<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceChange;
use App\Models\Holiday;
use App\Models\StaffAttendance;
use App\Models\StaffLeave;
use App\Models\User;
use App\Services\Csv;
use App\Services\Photo;
use App\Services\StaffPresence;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TeacherAttendanceController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to, $rows] = $this->recap($request);
        $date = $this->date($request, 'date', today()->toDateString());

        return view('admin.staff.index', [
            'from'    => $from,
            'to'      => $to,
            'date'    => $date,
            'rows'    => $rows,
            'records' => StaffAttendance::with('changes.editor')->where('date', $date)->get()->keyBy('user_id'),
            'leaves'  => StaffLeave::with('user')->orderByRaw("status = 'menunggu' desc")->latest('id')->limit(30)->get(),
        ]);
    }

    public function export(Request $request)
    {
        [$from, $to, $rows] = $this->recap($request);

        return Csv::download("rekap_guru_{$from}_{$to}.csv",
            ['Nama', 'Jabatan', 'Hadir', 'Terlambat', 'Menit terlambat', 'Pulang cepat', 'Menit lembur', 'Izin', 'Sakit', 'Cuti', 'Alpa', 'Jam kerja'],
            $rows->map(fn ($u) => [$u->name, $u->position, ...array_values($u->totals)]));
    }

    /** Koreksi oleh admin (mis. lupa absen). Nilai lama dan baru disimpan. */
    public function correct(Request $request)
    {
        $data = $request->validate([
            'user_id'      => ['required', Rule::exists('users', 'id')->whereIn('role', User::STAFF)],
            'date'         => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'status'       => ['required', Rule::in(StaffAttendance::STATUSES)],
            'check_in_at'  => ['nullable', 'date_format:H:i'],
            'check_out_at' => ['nullable', 'date_format:H:i', 'after:check_in_at'],
            'reason'       => ['required', 'string', 'max:200'],
        ]);

        DB::transaction(function () use ($request, $data) {
            $record = StaffAttendance::firstOrNew(['user_id' => $data['user_id'], 'date' => $data['date']]);
            $fields = ['status', 'check_in_at', 'check_out_at'];
            $before = $record->only($fields);

            $in = isset($data['check_in_at']) ? $data['check_in_at'].':00' : null;
            $out = isset($data['check_out_at']) ? $data['check_out_at'].':00' : null;
            $measured = StaffPresence::measure((int) $data['user_id'], $data['date'], $in, $out);
            $present = in_array($data['status'], ['hadir', 'terlambat'], true);

            $record->fill([
                'status'           => $data['status'],
                'check_in_at'      => $in,
                'check_out_at'     => $out,
                'late_minutes'     => $data['status'] === 'terlambat' ? $measured['late_minutes'] : 0,
                'early_minutes'    => $present ? $measured['early_minutes'] : 0,
                'overtime_minutes' => $present ? $measured['overtime_minutes'] : 0,
            ])->save();

            AttendanceChange::create([
                'staff_attendance_id' => $record->id,
                'changed_by'          => $request->user()->id,
                'before'              => $before,
                'after'               => $record->only($fields),
                'reason'              => $data['reason'],
            ]);
        });

        return back()->with('success', 'Presensi dikoreksi.');
    }

    public function decide(Request $request, StaffLeave $leave)
    {
        $status = $request->validate(['status' => ['required', 'in:disetujui,ditolak']])['status'];
        abort_if($leave->user_id === $request->user()->id, 403, 'Tidak bisa memutuskan pengajuan sendiri.');
        abort_unless($leave->status === 'menunggu', 422, 'Pengajuan sudah diproses.');

        DB::transaction(function () use ($request, $leave, $status) {
            $leave->update(['status' => $status, 'decided_by' => $request->user()->id]);
            if ($status !== 'disetujui') {
                return;
            }

            foreach (CarbonPeriod::create($leave->start_date, $leave->end_date) as $date) {
                if (! Holiday::isSchoolDay($date)) {
                    continue;
                }
                $record = StaffAttendance::firstOrNew(['user_id' => $leave->user_id, 'date' => $date->toDateString()]);
                if (! $record->check_in_at) {
                    $record->fill(['status' => $leave->type])->save();
                }
            }
        });

        return back()->with('success', "Pengajuan $status.");
    }

    public function proof(StaffAttendance $record, string $type)
    {
        return Photo::response($record->proofPath($type));
    }

    private function recap(Request $request): array
    {
        $from = $this->date($request, 'from', today()->startOfMonth()->toDateString());
        $to = $this->date($request, 'to', today()->toDateString());
        $records = StaffAttendance::whereBetween('date', [$from, $to])->get()->groupBy('user_id');

        $rows = User::where('role', 'guru')->orderBy('name')->get()->each(function (User $user) use ($records) {
            $mine = $records->get($user->id, collect());
            $worked = $mine->sum(fn ($r) => $r->check_in_at && $r->check_out_at ? strtotime($r->check_out_at) - strtotime($r->check_in_at) : 0);
            $user->totals = [
                'hadir'           => $mine->whereIn('status', ['hadir', 'terlambat'])->count(),
                'terlambat'       => $mine->where('late_minutes', '>', 0)->count(),
                'menit_terlambat' => (int) $mine->sum('late_minutes'),
                'pulang_cepat'    => $mine->where('early_minutes', '>', 0)->count(),
                'menit_lembur'    => (int) $mine->sum('overtime_minutes'),
                'izin'            => $mine->where('status', 'izin')->count(),
                'sakit'           => $mine->where('status', 'sakit')->count(),
                'cuti'            => $mine->where('status', 'cuti')->count(),
                'alpa'            => $mine->where('status', 'alpa')->count(),
                'jam_kerja'       => round($worked / 3600, 1),
            ];
        });

        return [$from, $to, $rows];
    }

    private function date(Request $request, string $key, string $default): string
    {
        return $request->validate([$key => ['nullable', 'date_format:Y-m-d']])[$key] ?? $default;
    }
}
