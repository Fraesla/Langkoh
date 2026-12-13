<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScanLog;
use App\Models\Student;
use App\Services\FaceMatcher;
use App\Services\Photo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class FaceController extends Controller
{
    public function show(Student $student)
    {
        return view('admin.students.face', [
            'student' => $student->load('faceDescriptors')->loadCount('faceDescriptors'),
            'scans' => ScanLog::where('student_id', $student->id)->latest('id')->take(10)->get(),
        ]);
    }

    public function store(Request $request, Student $student, FaceMatcher $matcher)
    {
        abort_unless($student->is_active, 422, 'Siswa tidak aktif.');

        $data = $request->validate([
            'consent'       => ['accepted'],
            'samples'       => ['required', 'array', 'list', 'min:3', 'max:5'],
            'samples.*'     => ['required', 'array', 'list', 'size:128'],
            'samples.*.*'   => ['required', 'numeric'],
            'photos'        => ['sometimes', 'array', 'list', 'max:5'],
            'photos.*'      => ['required', ...Photo::RULES],
        ]);

        // Tolak jika wajah ini sudah terdaftar atas nama siswa lain
        foreach ($data['samples'] as $sample) {
            if ($matcher->match($sample, $student->id)['student_id']) {
                throw ValidationException::withMessages(['samples' => 'Wajah ini mirip dengan siswa lain yang sudah terdaftar.']);
            }
        }

        $photos = array_map(Photo::decode(...), $data['photos'] ?? []);

        DB::transaction(function () use ($student, $data) {
            $student->faceDescriptors()->delete();
            foreach ($data['samples'] as $sample) {
                $student->faceDescriptors()->create(['descriptor' => array_map('floatval', $sample)]);
            }
            $student->update(['consent_at' => now()]);
        });

        Storage::disk('local')->deleteDirectory($student->photoDirectory());
        foreach ($photos as $i => $image) {
            Photo::put($student->photoDirectory().'/'.($i + 1).'.enc', $image);
        }

        return response()->json(['message' => 'Wajah berhasil didaftarkan.']);
    }

    public function photo(Student $student, int $number)
    {
        return Photo::response($student->photoDirectory()."/$number.enc");
    }

    public function destroy(Student $student)
    {
        $student->clearFaceData();

        return back()->with('success', 'Data wajah dihapus.');
    }
}
