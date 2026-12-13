@extends('admin.layouts.app')

@section('content')
<h2 class="mb-3">Kelas</h2>

@foreach ($classes->push(new \App\Models\SchoolClass) as $class)
    <div class="panel d-flex flex-wrap gap-2 mb-2">
        <form method="POST" class="d-flex gap-2 flex-grow-1"
              action="{{ $class->exists ? route('admin.classes.update', $class) : route('admin.classes.store') }}">
            @csrf
            @if ($class->exists) @method('PUT') @endif
            <input name="name" class="form-control" value="{{ $class->name }}" placeholder="Nama kelas" required>
            <input name="grade" type="number" min="1" max="12" class="form-control" value="{{ $class->grade }}" placeholder="Tingkat" required>
            <select name="homeroom_teacher_id" class="form-select">
                <option value="">Wali kelas</option>
                @foreach ($teachers as $teacher)
                    <option value="{{ $teacher->id }}" @selected($class->homeroom_teacher_id === $teacher->id)>{{ $teacher->name }}</option>
                @endforeach
            </select>
            <button class="btn btn-success">{{ $class->exists ? 'Simpan' : 'Tambah' }}</button>
        </form>
        @if ($class->exists)
            <form method="POST" action="{{ route('admin.classes.destroy', $class) }}" onsubmit="return confirm('Hapus kelas?')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger">Hapus</button>
            </form>
        @endif
    </div>
@endforeach
@endsection
