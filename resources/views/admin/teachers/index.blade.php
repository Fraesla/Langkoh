@extends('admin.layouts.app')

@section('content')
<div class="judul-halaman">
    <div>
        <h2>Data Guru</h2>
        <p>Tambah, ubah, dan hapus data guru.</p>
    </div>
    <span class="lencana lencana-guru">{{ $search === '' ? 'Jumlah guru' : 'Hasil pencarian' }}: <strong>{{ $teachers->count() }}</strong></span>
</div>

<section class="panel mb-3">
    <h5>Tambah Guru</h5>
    <form method="POST" action="{{ route('admin.teachers.store') }}" class="row g-3 tanpa-kotak">
        @csrf
        @include('admin.teachers._form')
        <div class="col-12"><button class="btn btn-success px-4">Tambah Guru</button></div>
    </form>

    <details class="mt-3">
        <summary class="text-muted">Impor banyak guru dari file CSV</summary>
        <form method="POST" action="{{ route('admin.users.import') }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 mt-2">
            @csrf
            <input type="file" name="file" accept=".csv" class="form-control" style="max-width:360px" required aria-label="File CSV guru">
            <button class="btn btn-outline-primary">Impor guru</button>
            <a class="btn btn-link" href="{{ route('admin.users.template') }}">Unduh contoh file</a>
        </form>
        <small class="text-muted">Dari Excel, simpan sebagai CSV.</small>
    </details>
</section>

<form method="GET" class="d-flex flex-wrap gap-2 mb-3">
    <input type="search" name="cari" value="{{ $search }}" class="form-control" style="max-width:320px" placeholder="Cari nama, email, atau jabatan" aria-label="Cari guru">
    <button class="btn btn-outline-primary">Cari</button>
    @if ($search !== '') <a href="{{ route('admin.teachers.index') }}" class="btn btn-link">Tampilkan semua</a> @endif
</form>

<div class="table-responsive">
<table class="table table-bordered bg-white align-middle">
    <thead><tr><th>Nama</th><th>Jabatan</th><th>Status</th><th>Wali Kelas</th><th class="text-end">Gaji Pokok</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
        @forelse ($teachers as $teacher)
            <tr>
                <td>
                    <div class="orang">
                        <span class="avatar">{{ mb_strtoupper(mb_substr($teacher->name, 0, 1)) }}</span>
                        <div><strong>{{ $teacher->name }}</strong><div class="small text-muted">{{ $teacher->email }}</div></div>
                    </div>
                </td>
                <td>{{ $teacher->position ?? '-' }}</td>
                <td>{{ $teacher->employment_status ?? '-' }}</td>
                <td>{{ $classes->get($teacher->id)?->pluck('name')->join(', ') ?? '-' }}</td>
                <td class="text-end text-nowrap">Rp {{ number_format((int) $teacher->base_salary, 0, ',', '.') }}</td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('admin.teachers.edit', $teacher) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                    <form method="POST" action="{{ route('admin.teachers.destroy', $teacher) }}" class="d-inline" onsubmit="return confirm('Hapus data guru ini beserta akunnya?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-muted">{{ $search === '' ? 'Belum ada data guru.' : 'Tidak ada guru yang cocok.' }}</td></tr>
        @endforelse
    </tbody>
</table>
</div>
@endsection
