<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceSetting;
use App\Models\Holiday;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        return view('admin.settings.index', [
            'setting'  => AttendanceSetting::current(),
            'holidays' => Holiday::where('date', '>=', today()->startOfYear()->toDateString())->orderBy('date')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $times = $request->validate([
            'check_in_start'  => ['required', 'date_format:H:i'],
            'late_after'      => ['required', 'date_format:H:i', 'after:check_in_start'],
            'check_out_start' => ['required', 'date_format:H:i', 'after:late_after'],
            'staff_in'        => ['sometimes', 'required', 'date_format:H:i'],
            'staff_out'       => ['sometimes', 'required', 'date_format:H:i', 'after:staff_in'],
        ]);

        $other = $request->validate([
            'latitude'      => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude'     => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'radius'        => ['nullable', 'integer', 'between:20,5000'],
            'school_year'   => ['sometimes', 'required', 'string', 'max:20'],
            'semester'      => ['sometimes', 'required', 'in:Ganjil,Genap'],
            'deduct_late'   => ['sometimes', 'required', 'integer', 'min:0'],
            'deduct_early'  => ['sometimes', 'required', 'integer', 'min:0'],
            'deduct_absent' => ['sometimes', 'required', 'integer', 'min:0'],
            'overtime_rate' => ['sometimes', 'required', 'integer', 'min:0'],
        ]);
        $other['radius'] ??= 200;

        AttendanceSetting::current()->update(array_map(fn ($time) => "$time:00", $times) + $other);

        return back()->with('success', 'Pengaturan disimpan.');
    }

    public function storeHoliday(Request $request)
    {
        Holiday::create($request->validate([
            'date'        => ['required', 'date_format:Y-m-d', 'unique:holidays,date'],
            'description' => ['required', 'string', 'max:100'],
        ]));

        return back()->with('success', 'Hari libur ditambahkan.');
    }

    public function destroyHoliday(Holiday $holiday)
    {
        $holiday->delete();

        return back()->with('success', 'Hari libur dihapus.');
    }
}
