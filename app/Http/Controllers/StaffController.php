<?php

namespace App\Http\Controllers;

use App\Models\Payslip;
use App\Models\StaffAttendance;
use App\Models\StaffLeave;
use App\Models\TeachingSchedule;
use App\Services\Location;
use App\Services\Photo;
use App\Services\StaffPresence;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Halaman milik pegawai sendiri: presensi, izin, dan slip gaji. */
class StaffController extends Controller
{
    public function presence(Request $request)
    {
        $user = $request->user();
        $today = today()->toDateString();

        return view('staff.presence', [
            'record'  => StaffAttendance::where('user_id', $user->id)->where('date', $today)->first(),
            'shift'   => StaffPresence::shift($user->id, $today),
            'history' => StaffAttendance::where('user_id', $user->id)->latest('date')->take(31)->get(),
            'lessons' => TeachingSchedule::with('schoolClass')->where('user_id', $user->id)->orderBy('day')->orderBy('start')->get(),
        ]);
    }

    public function record(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:masuk,pulang'],
            'photo'  => ['required', ...Photo::RULES],
        ] + Location::RULES);

        if ($problem = Location::problem($data)) {
            return response()->json(['message' => $problem], 422);
        }
        $image = Photo::decode($data['photo']);

        $user = $request->user();
        $today = today()->toDateString();
        $time = now()->format('H:i:s');
        $record = StaffAttendance::firstOrNew(['user_id' => $user->id, 'date' => $today]);
        $type = $data['action'] === 'masuk' ? 'in' : 'out';

        if ($type === 'in' && $record->check_in_at) {
            return response()->json(['message' => 'Anda sudah absen masuk.'], 422);
        }
        if ($type === 'out' && (! $record->check_in_at || $record->check_out_at)) {
            return response()->json(['message' => $record->check_in_at ? 'Anda sudah absen pulang.' : 'Absen masuk dulu.'], 422);
        }

        $record->{"check_{$type}_at"} = $time;
        $record->{"check_{$type}_lat"} = $data['latitude'] ?? null;
        $record->{"check_{$type}_lng"} = $data['longitude'] ?? null;
        $record->fill(StaffPresence::measure($user->id, $today, $record->check_in_at, $record->check_out_at))->save();
        Photo::put($record->proofPath($type), $image);

        return response()->json(['message' => "Absen {$data['action']} tercatat pukul $time."]);
    }

    public function leaves(Request $request)
    {
        return view('staff.leaves', ['leaves' => StaffLeave::where('user_id', $request->user()->id)->latest('id')->paginate(20)]);
    }

    public function storeLeave(Request $request)
    {
        $this->createLeave($request);

        return back()->with('success', 'Pengajuan dikirim, menunggu persetujuan.');
    }

    protected function createLeave(Request $request): StaffLeave
    {
        $data = $request->validate([
            'type'       => ['required', 'in:izin,sakit,cuti'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date'   => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'reason'     => ['required', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        if (CarbonPeriod::create($data['start_date'], $data['end_date'])->count() > 90) {
            throw ValidationException::withMessages(['end_date' => 'Maksimal 90 hari per pengajuan.']);
        }
        $data['attachment'] = $request->file('attachment')?->store('staff-leave-attachments', 'local');

        return StaffLeave::create($data + ['user_id' => $request->user()->id]);
    }

    public function attachment(Request $request, StaffLeave $leave)
    {
        abort_unless($leave->user_id === $request->user()->id || $request->user()->hasRole('admin', 'kepala'), 403);
        abort_unless($leave->attachment && Storage::disk('local')->exists($leave->attachment), 404);

        return Storage::disk('local')->download($leave->attachment);
    }

    public function payslips(Request $request)
    {
        return view('staff.payslips', [
            'slips' => Payslip::where('user_id', $request->user()->id)->where('status', 'disahkan')->latest('period')->get(),
        ]);
    }

    /** Slip gaji untuk dicetak. Pegawai hanya bisa membuka miliknya yang sudah disahkan. */
    public function slip(Request $request, Payslip $payslip)
    {
        $user = $request->user();
        abort_unless($user->hasRole('admin', 'kepala')
            || ($payslip->user_id === $user->id && $payslip->status === 'disahkan'), 403);

        return view('staff.slip', ['slip' => $payslip->load(['user', 'approver'])]);
    }
}
