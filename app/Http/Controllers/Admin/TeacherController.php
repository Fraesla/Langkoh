<?php

namespace App\Http\Controllers\Admin;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\Request;

/** Data guru: akun dengan peran guru. Validasi dan aturan hapus sama dengan Guru & Akun. */
class TeacherController extends UserController
{
    public function index()
    {
        $search = trim((string) request()->query('cari'));
        $teachers = User::where('role', 'guru')
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q->where('name', 'like', "%$search%")
                ->orWhere('email', 'like', "%$search%")->orWhere('position', 'like', "%$search%")))
            ->orderBy('name')->get();

        return view('admin.teachers.index', [
            'teachers' => $teachers,
            'search'   => $search,
            'classes'  => SchoolClass::whereNotNull('homeroom_teacher_id')->orderBy('name')->get()->groupBy('homeroom_teacher_id'),
        ]);
    }

    public function store(Request $request)
    {
        parent::store($request->merge(['role' => 'guru']));

        return redirect()->route('admin.teachers.index')->with('success', 'Data guru ditambahkan.');
    }

    public function edit(User $user)
    {
        abort_unless($user->role === 'guru', 404);

        return view('admin.teachers.edit', ['teacher' => $user]);
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->role === 'guru', 404);
        parent::update($request->merge(['role' => 'guru']), $user);

        return redirect()->route('admin.teachers.index')->with('success', 'Data guru disimpan.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless($user->role === 'guru', 404);

        return parent::destroy($request, $user);
    }
}
