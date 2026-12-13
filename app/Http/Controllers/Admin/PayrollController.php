<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payslip;
use App\Services\Csv;
use App\Services\Payroll;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        $period = $this->period($request);

        return view('admin.payroll.index', ['period' => $period, 'slips' => $this->slips($period)]);
    }

    public function generate(Request $request, Payroll $payroll)
    {
        $count = $payroll->generate($this->period($request));

        return back()->with('success', "$count slip dihitung.");
    }

    public function update(Request $request, Payslip $payslip)
    {
        abort_unless($payslip->status === 'draf', 422, 'Slip sudah disahkan.');

        $data = $request->validate([
            'adjustment' => ['required', 'integer', 'between:-1000000000,1000000000'],
            'note'       => ['nullable', 'string', 'max:200'],
        ]);
        $payslip->update($data);

        return back()->with('success', 'Penyesuaian disimpan.');
    }

    /** Kepala sekolah mengesahkan semua slip draf pada satu periode. */
    public function approve(Request $request)
    {
        $count = Payslip::where('period', $this->period($request))->where('status', 'draf')
            ->update(['status' => 'disahkan', 'approved_by' => $request->user()->id, 'approved_at' => now()]);

        return back()->with('success', "$count slip disahkan.");
    }

    public function export(Request $request)
    {
        $period = $this->period($request);

        return Csv::download("gaji_$period.csv",
            ['Nama', 'Jabatan', 'Gaji pokok', 'Tunjangan', 'Bonus', 'Lembur', 'Potongan', 'Penyesuaian', 'Diterima', 'Status'],
            $this->slips($period)->map(fn ($s) => [$s->user->name, $s->user->position, $s->base_salary, $s->allowance,
                $s->bonus, $s->overtime, $s->deduction, $s->adjustment, $s->total(), $s->status]));
    }

    private function slips(string $period)
    {
        return Payslip::with('user')->where('period', $period)->get()->sortBy('user.name')->values();
    }

    private function period(Request $request): string
    {
        return $request->validate(['period' => ['nullable', 'date_format:Y-m']])['period'] ?? now()->format('Y-m');
    }
}
