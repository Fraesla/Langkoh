@extends('admin.layouts.app')

@section('content')
@php($labels = \App\Models\User::LABELS)
<div class="judul-halaman">
    <div>
        <h2>Guru &amp; Akun</h2>
        <p>Kelola akun masuk, peran, dan data kepegawaian.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @foreach ($labels as $role => $label)
            <span class="lencana lencana-{{ $role }}">{{ $label }}: <strong>{{ $users->where('role', $role)->count() }}</strong></span>
        @endforeach
    </div>
</div>

<section class="panel mb-3">
    <h5>Tambah Akun</h5>
    <form method="POST" action="{{ route('admin.users.store') }}" class="row g-3 tanpa-kotak">
        @csrf
        <div class="col-md-6 col-xl-3"><label class="form-label" for="name">Nama</label><input id="name" name="name" class="form-control" placeholder="Nama lengkap" value="{{ old('name') }}" required></div>
        <div class="col-md-6 col-xl-3"><label class="form-label" for="email">Email</label><input id="email" name="email" type="email" class="form-control" placeholder="nama@sekolah.sch.id" value="{{ old('email') }}" required></div>
        <div class="col-md-6 col-xl-2"><label class="form-label" for="password">Password</label><input id="password" name="password" type="password" class="form-control" placeholder="Minimal 8 karakter" autocomplete="new-password" required></div>
        <div class="col-md-6 col-xl-2">
            <label class="form-label" for="role">Peran</label>
            <select id="role" name="role" class="form-select">
                @foreach ($labels as $role => $label)
                    <option value="{{ $role }}" @selected(old('role', 'guru') === $role)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-xl-2 d-flex align-items-end"><button class="btn btn-success w-100">Tambah</button></div>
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

<div class="table-responsive">
<table class="table table-bordered bg-white align-middle">
    <thead><tr><th>Nama</th><th>Peran</th><th>Jabatan</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
        @foreach ($users as $user)
            <tr>
                <td>
                    <div class="orang">
                        <span class="avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        <div><strong>{{ $user->name }}</strong><div class="small text-muted">{{ $user->email }}</div></div>
                    </div>
                </td>
                <td><span class="lencana lencana-{{ $user->role }}">{{ $labels[$user->role] }}</span></td>
                <td>{{ $user->position ?? '-' }}</td>
                <td>{{ $user->employment_status ?? '-' }}</td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="d-inline" onsubmit="return confirm('Hapus akun?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" @disabled($user->is(auth()->user()))>Hapus</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
</div>
@endsection
