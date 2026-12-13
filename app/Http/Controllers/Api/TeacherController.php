<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Admin\UserController;
use App\Models\User;
use Illuminate\Http\Request;

/** Data guru untuk admin. Validasi dan aturan hapus sama dengan web. */
class TeacherController extends UserController
{
    public function index()
    {
        return ['data' => User::where('role', 'guru')->orderBy('name')->get()];
    }

    public function store(Request $request)
    {
        User::create($this->validated($request->merge(['role' => 'guru'])));

        return response()->json(['message' => 'Data guru ditambahkan.'], 201);
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->role === 'guru', 404);
        $data = $this->validated($request->merge(['role' => 'guru']), $user);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);

        return ['message' => 'Data guru disimpan.'];
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless($user->role === 'guru', 404);
        if ($this->hasHistory($user)) {
            return response()->json(['message' => 'Guru ini punya riwayat presensi atau gaji, jadi tidak bisa dihapus.'], 422);
        }
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'Data guru dihapus.']);
    }
}
