<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Admin\ReportController;
use Illuminate\Http\Request;

/** Absensi siswa per tanggal. Guru hanya melihat dan mengubah kelas walinya. */
class AttendanceController extends ReportController
{
    public function index(Request $request)
    {
        $date = $this->date($request, 'date');

        return [
            'date' => $date,
            'data' => $this->students($request)->where('is_active', true)
                ->with(['schoolClass', 'attendances' => fn ($q) => $q->where('date', $date)])
                ->orderBy('name')->get()->map(fn ($s) => [
                    'id'        => $s->id,
                    'nis'       => $s->nis,
                    'name'      => $s->name,
                    'class'     => $s->schoolClass->name,
                    'status'    => $s->attendances->first()?->status,
                    'check_in'  => $s->attendances->first()?->check_in_at,
                    'check_out' => $s->attendances->first()?->check_out_at,
                ]),
        ];
    }

    public function store(Request $request)
    {
        $this->setStatus($request);

        return response()->json(['message' => 'Absensi diperbarui.']);
    }
}
