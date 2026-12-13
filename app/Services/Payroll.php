<?php

namespace App\Services;

use App\Models\AttendanceSetting;
use App\Models\Payslip;
use App\Models\StaffAttendance;
use App\Models\User;
use Illuminate\Support\Carbon;

class Payroll
{
    /** Hitung ulang slip berstatus draf untuk satu bulan (format Y-m). Yang sudah disahkan tidak diubah. */
    public function generate(string $period): int
    {
        $setting = AttendanceSetting::current();
        $month = Carbon::createFromFormat('!Y-m', $period);
        $count = 0;

        foreach (User::whereIn('role', User::STAFF)->get() as $user) {
            $slip = Payslip::firstOrNew(['user_id' => $user->id, 'period' => $period]);
            if ($slip->status === 'disahkan') {
                continue;
            }

            $records = StaffAttendance::where('user_id', $user->id)
                ->whereBetween('date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])->get();

            $detail = [
                'hadir'        => $records->whereIn('status', ['hadir', 'terlambat'])->count(),
                'terlambat'    => $records->where('late_minutes', '>', 0)->count(),
                'pulang_cepat' => $records->where('early_minutes', '>', 0)->count(),
                'izin'         => $records->where('status', 'izin')->count(),
                'sakit'        => $records->where('status', 'sakit')->count(),
                'cuti'         => $records->where('status', 'cuti')->count(),
                'alpa'         => $records->where('status', 'alpa')->count(),
                'menit_lembur' => (int) $records->sum('overtime_minutes'),
            ];

            $slip->fill([
                'base_salary' => $user->base_salary,
                'allowance'   => $user->allowance,
                'bonus'       => $user->bonus,
                'overtime'    => (int) round($detail['menit_lembur'] / 60 * $setting->overtime_rate),
                'deduction'   => $detail['terlambat'] * $setting->deduct_late
                    + $detail['pulang_cepat'] * $setting->deduct_early
                    + $detail['alpa'] * $setting->deduct_absent,
                'detail'      => $detail,
                'status'      => 'draf',
            ])->save();
            $count++;
        }

        return $count;
    }
}
