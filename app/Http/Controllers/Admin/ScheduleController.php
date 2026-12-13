<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\TeacherShift;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    public function index()
    {
        return view('admin.schedules.index', [
            'teachers' => User::whereIn('role', User::STAFF)->orderBy('name')->get(),
            'classes'  => SchoolClass::orderBy('name')->get(),
            'shifts'   => TeacherShift::with('user')->orderBy('user_id')->orderBy('day')->get(),
            'lessons'  => TeachingSchedule::with(['user', 'schoolClass'])->orderBy('day')->orderBy('start')->get(),
        ]);
    }

    public function storeShift(Request $request)
    {
        $data = $this->validated($request);
        TeacherShift::updateOrCreate(['user_id' => $data['user_id'], 'day' => $data['day']],
            ['start' => $data['start'].':00', 'end' => $data['end'].':00']);

        return back()->with('success', 'Shift disimpan.');
    }

    public function destroyShift(TeacherShift $shift)
    {
        $shift->delete();

        return back()->with('success', 'Shift dihapus.');
    }

    public function storeLesson(Request $request)
    {
        $data = $this->validated($request, [
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'subject'         => ['required', 'string', 'max:100'],
        ]);
        TeachingSchedule::create(['start' => $data['start'].':00', 'end' => $data['end'].':00'] + $data);

        return back()->with('success', 'Jadwal mengajar ditambahkan.');
    }

    public function destroyLesson(TeachingSchedule $lesson)
    {
        $lesson->delete();

        return back()->with('success', 'Jadwal dihapus.');
    }

    private function validated(Request $request, array $extra = []): array
    {
        return $request->validate($extra + [
            'user_id' => ['required', Rule::exists('users', 'id')->whereIn('role', User::STAFF)],
            'day'     => ['required', 'integer', 'between:1,7'],
            'start'   => ['required', 'date_format:H:i'],
            'end'     => ['required', 'date_format:H:i', 'after:start'],
        ]);
    }
}
