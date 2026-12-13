<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClassController extends Controller
{
    public function index()
    {
        return view('admin.classes.index', [
            'classes'  => SchoolClass::with('homeroomTeacher')->withCount('students')->orderBy('grade')->orderBy('name')->get(),
            'teachers' => User::where('role', 'guru')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        SchoolClass::create($this->validated($request));

        return back()->with('success', 'Kelas ditambahkan.');
    }

    public function update(Request $request, SchoolClass $class)
    {
        $class->update($this->validated($request, $class));

        return back()->with('success', 'Kelas diperbarui.');
    }

    public function destroy(SchoolClass $class)
    {
        if ($class->students()->exists()) {
            return back()->with('error', 'Kelas masih memiliki siswa.');
        }
        $class->delete();

        return back()->with('success', 'Kelas dihapus.');
    }

    private function validated(Request $request, ?SchoolClass $class = null): array
    {
        return $request->validate([
            'name'                => ['required', 'string', 'max:50', Rule::unique('school_classes')->ignore($class)],
            'grade'               => ['required', 'integer', 'between:1,12'],
            'homeroom_teacher_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'guru')],
        ]);
    }
}
