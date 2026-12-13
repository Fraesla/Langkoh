<?php

namespace App\Http\Controllers\Api;

use App\Models\Payslip;
use App\Models\StaffAttendance;
use App\Models\StaffLeave;
use App\Services\StaffPresence;
use Illuminate\Http\Request;

/** Milik guru sendiri. Absen masuk/pulang memakai method record() yang sama dengan web. */
class StaffController extends \App\Http\Controllers\StaffController
{
    public function presence(Request $request)
    {
        $user = $request->user();
        $today = today()->toDateString();

        return [
            'record'  => StaffAttendance::where('user_id', $user->id)->where('date', $today)->first(),
            'shift'   => StaffPresence::shift($user->id, $today),
            'history' => StaffAttendance::where('user_id', $user->id)->latest('date')->take(31)->get(),
        ];
    }

    public function leaves(Request $request)
    {
        return ['data' => StaffLeave::where('user_id', $request->user()->id)->latest('id')->take(30)->get()];
    }

    public function storeLeave(Request $request)
    {
        $this->createLeave($request);

        return response()->json(['message' => 'Pengajuan dikirim, menunggu persetujuan.'], 201);
    }

    public function payslips(Request $request)
    {
        return ['data' => Payslip::where('user_id', $request->user()->id)->where('status', 'disahkan')->latest('period')->get()
            ->map(fn (Payslip $slip) => $slip->only(['id', 'period', 'base_salary', 'allowance', 'bonus', 'overtime', 'deduction', 'adjustment'])
                + ['total' => $slip->total()])];
    }
}
