@extends('admin.layouts.app')

@section('content')
<div class="judul-halaman">
    <div>
        <h2>Data Siswa</h2>
        <p>{{ $students->total() }} siswa {{ $search ? "cocok dengan \"$search\"" : 'terdaftar' }}.</p>
    </div>
    <a href="{{ route('admin.students.create') }}" class="btn btn-success">+ Tambah Siswa</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <section class="panel h-100">
            <h6>Cari siswa</h6>
            <form class="d-flex gap-2">
                <input name="q" value="{{ $search }}" class="form-control" placeholder="Nama atau NIS" aria-label="Nama atau NIS">
                <button class="btn btn-outline-primary">Cari</button>
            </form>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="panel h-100">
            <h6>Cetak kartu QR</h6>
            <form action="{{ route('admin.students.cards') }}" class="d-flex gap-2">
                <select name="class_id" class="form-select" aria-label="Kelas">
                    <option value="">Semua kelas</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>
                <button class="btn btn-outline-primary">Cetak</button>
            </form>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="panel h-100">
            <h6>Impor dari CSV</h6>
            <form method="POST" action="{{ route('admin.students.import') }}" enctype="multipart/form-data" class="d-flex gap-2">
                @csrf
                <input type="file" name="file" accept=".csv" class="form-control" required aria-label="File CSV siswa">
                <button class="btn btn-outline-primary">Impor</button>
            </form>
            <small><a href="{{ route('admin.students.template') }}">Unduh contoh file</a></small>
        </section>
    </div>
</div>

<div class="table-responsive">
<table class="table table-bordered bg-white align-middle">
    <thead><tr><th>Nama</th><th>Kelas</th><th>Wajah</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
        @forelse ($students as $student)
            <tr>
                <td>
                    <div class="orang">
                        <span class="avatar">{{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}</span>
                        <div><strong>{{ $student->name }}</strong><div class="small text-muted">NIS {{ $student->nis }}</div></div>
                    </div>
                </td>
                <td>{{ $student->schoolClass->name }}</td>
                <td><span class="lencana {{ $student->face_descriptors_count ? 'lencana-ya' : 'lencana-belum' }}">{{ $student->face_descriptors_count ? 'Terdaftar' : 'Belum' }}</span></td>
                <td><span class="lencana {{ $student->is_active ? 'lencana-ya' : 'lencana-tidak' }}">{{ $student->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('admin.students.edit', $student) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                    <a href="{{ route('admin.students.face', $student) }}" class="btn btn-sm btn-outline-success">Wajah</a>
                    <a href="{{ route('admin.students.cards', ['student_id' => $student->id]) }}" class="btn btn-sm btn-outline-success">Kartu QR</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada siswa.</td></tr>
        @endforelse
    </tbody>
</table>
</div>
{{ $students->links() }}
@endsection
