@extends('admin.layouts.app')

@section('content')
<h2 class="mb-3">{{ $student->exists ? 'Ubah' : 'Tambah' }} Siswa</h2>

<form method="POST" enctype="multipart/form-data" class="panel" style="max-width:560px"
      action="{{ $student->exists ? route('admin.students.update', $student) : route('admin.students.store') }}">
    @csrf
    @if ($student->exists) @method('PUT') @endif

    <label class="form-label">NIS</label>
    <input name="nis" class="form-control mb-3" value="{{ old('nis', $student->nis) }}" required>

    <label class="form-label">Nama</label>
    <input name="name" class="form-control mb-3" value="{{ old('name', $student->name) }}" required>

    <label class="form-label">Kelas</label>
    <select name="school_class_id" class="form-select mb-3" required>
        <option value="">Pilih kelas</option>
        @foreach ($classes as $class)
            <option value="{{ $class->id }}" @selected(old('school_class_id', $student->school_class_id) == $class->id)>{{ $class->name }}</option>
        @endforeach
    </select>

    <label class="form-label">No. WhatsApp Orang Tua / Wali</label>
    <input name="parent_phone" class="form-control mb-3" value="{{ old('parent_phone', $student->parent_phone) }}" placeholder="08xxxxxxxxxx">

    <label class="form-label">Foto identitas (JPG/PNG, maks. 2 MB)</label>
    @if ($student->photo)
        <img src="{{ route('admin.students.photo', $student) }}" alt="Foto {{ $student->name }}" class="d-block rounded mb-2" style="max-height:120px">
    @endif
    <input type="file" name="photo" accept=".jpg,.jpeg,.png" class="form-control mb-3">

    <div class="form-check mb-3">
        <input type="checkbox" name="is_active" value="1" id="is_active" class="form-check-input" @checked($student->is_active)>
        <label for="is_active" class="form-check-label">Aktif (jika dimatikan, data wajah dihapus)</label>
    </div>

    <button class="btn btn-success">Simpan</button>
    <a href="{{ route('admin.students.index') }}" class="btn btn-link">Batal</a>
</form>

@if ($student->exists)
    <form method="POST" action="{{ route('admin.students.qr', $student) }}" class="mt-3"
          onsubmit="return confirm('Kartu QR lama tidak berlaku lagi. Lanjutkan?')">
        @csrf
        <button class="btn btn-sm btn-outline-danger">Ganti kode QR (kartu hilang)</button>
    </form>
@endif
@endsection
