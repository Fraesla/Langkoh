<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('q')->trim()->toString();

        $students = Student::with('schoolClass')->withCount('faceDescriptors')
            ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%$search%")->orWhere('nis', 'like', "%$search%")))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.students.index', ['students' => $students, 'search' => $search,
            'classes' => SchoolClass::orderBy('name')->get()]);
    }

    public function create()
    {
        return $this->form(new Student(['is_active' => true]));
    }

    public function edit(Student $student)
    {
        return $this->form($student);
    }

    public function store(Request $request)
    {
        $student = Student::create($this->validated($request));

        return redirect()->route('admin.students.face', $student)->with('success', 'Siswa ditambahkan. Lanjutkan daftar wajah.');
    }

    public function update(Request $request, Student $student)
    {
        $student->update($this->validated($request, $student));

        // Siswa lulus/pindah: data wajahnya langsung dihapus, riwayat absensi tetap ada
        if (! $student->is_active) {
            $student->clearFaceData();
        }

        return redirect()->route('admin.students.index')->with('success', 'Data siswa diperbarui.');
    }

    /** Kartu QR: satu siswa, atau semua siswa aktif di satu kelas */
    public function cards(Request $request)
    {
        $students = Student::with('schoolClass')->where('is_active', true)
            ->when($request->integer('student_id'), fn ($q, $id) => $q->whereKey($id))
            ->when($request->integer('class_id'), fn ($q, $id) => $q->where('school_class_id', $id))
            ->orderBy('name')->get();

        return view('admin.students.cards', ['students' => $students]);
    }

    /** Ganti kode QR, misalnya kartu hilang. Kartu lama tidak berlaku lagi. */
    public function renewQr(Student $student)
    {
        $student->update(['qr_token' => Str::random(32)]);

        return back()->with('success', "Kode QR {$student->name} diganti. Cetak kartu baru.");
    }

    public function photo(Student $student)
    {
        abort_unless($student->photo && Storage::disk('local')->exists($student->photo), 404);

        return Storage::disk('local')->response($student->photo);
    }

    public function template()
    {
        return Csv::download('contoh_impor_siswa.csv', ['nis', 'nama', 'kelas', 'hp_ortu'],
            [['2001', 'Nama Siswa', SchoolClass::value('name') ?? 'I A', '081200000000']]);
    }

    public function import(Request $request)
    {
        $file = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:1024']])['file'];
        $classes = SchoolClass::pluck('id', 'name');
        $errors = [];
        $valid = [];

        foreach (Csv::read($file, ['nis', 'nama', 'kelas']) as $line => $row) {
            if ($row['nis'] === '' || $row['nama'] === '' || mb_strlen($row['nis']) > 30 || mb_strlen($row['nama']) > 100) {
                $errors[] = "Baris $line: NIS atau nama kosong / terlalu panjang.";
            } elseif (! isset($classes[$row['kelas']])) {
                $errors[] = "Baris $line: kelas \"{$row['kelas']}\" belum ada.";
            } else {
                $valid[] = $row;
            }
        }

        if ($errors) {
            throw ValidationException::withMessages(['file' => implode(' ', array_slice($errors, 0, 5))]);
        }

        DB::transaction(function () use ($valid, $classes) {
            foreach ($valid as $row) {
                $data = ['name' => $row['nama'], 'school_class_id' => $classes[$row['kelas']]];
                if (($row['hp_ortu'] ?? '') !== '') {
                    $data['parent_phone'] = mb_substr($row['hp_ortu'], 0, 20);
                }
                Student::updateOrCreate(['nis' => $row['nis']], $data);
            }
        });

        return back()->with('success', count($valid).' siswa diimpor.');
    }

    private function form(Student $student)
    {
        return view('admin.students.form', ['student' => $student, 'classes' => SchoolClass::orderBy('name')->get()]);
    }

    protected function validated(Request $request, ?Student $student = null): array
    {
        $data = $request->validate([
            'nis'             => ['required', 'string', 'max:30', Rule::unique('students')->ignore($student)],
            'name'            => ['required', 'string', 'max:100'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'parent_phone'    => ['nullable', 'string', 'max:20'],
            'photo'           => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        unset($data['photo']);
        if ($request->hasFile('photo')) {
            if ($student?->photo) {
                Storage::disk('local')->delete($student->photo);
            }
            $data['photo'] = $request->file('photo')->store('student-photos', 'local');
        }

        return $data;
    }
}
