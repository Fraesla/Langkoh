<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payslip;
use App\Models\StaffAttendance;
use App\Models\User;
use App\Services\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', ['users' => User::orderBy('role')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        User::create($this->validated($request));

        return back()->with('success', 'Akun dibuat.');
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', ['user' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
        if ($user->is($request->user())) {
            unset($data['role']); // jangan sampai admin mengunci dirinya sendiri
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'Data pegawai disimpan.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Tidak bisa menghapus akun sendiri.');
        }
        if ($this->hasHistory($user)) {
            return back()->with('error', 'Akun ini punya riwayat presensi atau gaji, jadi tidak bisa dihapus.');
        }
        $user->delete();

        return back()->with('success', 'Akun dihapus.');
    }

    public function template()
    {
        return Csv::download('contoh_impor_guru.csv',
            ['nama', 'email', 'password', 'jabatan', 'status', 'gaji_pokok', 'tunjangan'],
            [['Nama Guru', 'guru2@langkoh.test', 'gantipassword', 'Guru Kelas', 'Tetap', 2000000, 300000]]);
    }

    /** Impor guru dari CSV. Semua baris diperiksa dulu; jika ada yang salah, tidak ada yang disimpan. */
    public function import(Request $request)
    {
        $file = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:1024']])['file'];
        $errors = [];
        $valid = [];

        foreach (Csv::read($file, ['nama', 'email', 'password']) as $line => $row) {
            $existing = User::where('email', $row['email'])->first();
            $ok = $row['nama'] !== '' && filter_var($row['email'], FILTER_VALIDATE_EMAIL)
                && (! $existing || $existing->role === 'guru')
                && ($existing || strlen($row['password']) >= 8)
                && ctype_digit(($row['gaji_pokok'] ?? '') ?: '0') && ctype_digit(($row['tunjangan'] ?? '') ?: '0');
            $ok ? $valid[] = [$existing, $row] : $errors[] = "Baris $line tidak valid (email, password min. 8, atau angka gaji).";
        }

        if ($errors) {
            throw ValidationException::withMessages(['file' => implode(' ', array_slice($errors, 0, 5))]);
        }

        DB::transaction(function () use ($valid) {
            foreach ($valid as [$existing, $row]) {
                $data = [
                    'name'              => mb_substr($row['nama'], 0, 100),
                    'position'          => ($row['jabatan'] ?? '') ?: null,
                    'employment_status' => ($row['status'] ?? '') ?: null,
                    'base_salary'       => (int) ($row['gaji_pokok'] ?? 0),
                    'allowance'         => (int) ($row['tunjangan'] ?? 0),
                ];
                // Password akun yang sudah ada tidak ditimpa
                $existing
                    ? $existing->update($data)
                    : User::create($data + ['email' => $row['email'], 'password' => $row['password'], 'role' => 'guru']);
            }
        });

        return back()->with('success', count($valid).' data guru diimpor.');
    }

    protected function hasHistory(User $user): bool
    {
        return Payslip::where('user_id', $user->id)->exists() || StaffAttendance::where('user_id', $user->id)->exists();
    }

    protected function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name'              => ['required', 'string', 'max:100'],
            'email'             => ['required', 'email', Rule::unique('users')->ignore($user)],
            'password'          => [$user ? 'nullable' : 'required', Password::min(8)],
            'role'              => ['required', Rule::in(User::ROLES)],
            'position'          => ['nullable', 'string', 'max:100'],
            'employment_status' => ['nullable', 'string', 'max:50'],
            'base_salary'       => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'allowance'         => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'bonus'             => ['nullable', 'integer', 'min:0', 'max:1000000000'],
        ]);

        foreach (['base_salary', 'allowance', 'bonus'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] ??= 0;
            }
        }

        return $data;
    }
}
