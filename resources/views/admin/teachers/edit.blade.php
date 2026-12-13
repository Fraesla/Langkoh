@extends('admin.layouts.app')

@section('content')
<div class="judul-halaman">
    <div>
        <h2>Ubah Data Guru</h2>
        <p>{{ $teacher->name }} &middot; {{ $teacher->email }}</p>
    </div>
</div>

<form method="POST" action="{{ route('admin.teachers.update', $teacher) }}" class="panel">
    @csrf @method('PUT')
    <div class="row g-3 tanpa-kotak">
        @include('admin.teachers._form')
    </div>
    <div class="mt-4">
        <button class="btn btn-success px-4">Simpan</button>
        <a href="{{ route('admin.teachers.index') }}" class="btn btn-link">Batal</a>
    </div>
</form>
@endsection
