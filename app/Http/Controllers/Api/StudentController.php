<?php

namespace App\Http\Controllers\Api;

use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\Request;

class StudentController extends \App\Http\Controllers\Admin\StudentController
{
    public function index(Request $request)
    {
        return [
            'data'    => Student::with('schoolClass:id,name')->orderBy('name')->get(),
            'classes' => SchoolClass::orderBy('name')->get(['id', 'name']),
        ];
    }

    public function store(Request $request)
    {
        Student::create($this->validated($request));

        return response()->json(['message' => 'Siswa ditambahkan.'], 201);
    }

    public function update(Request $request, Student $student)
    {
        $student->update($this->validated($request, $student));
        if (! $student->is_active) {
            $student->clearFaceData();
        }

        return ['message' => 'Data siswa disimpan.'];
    }
}
