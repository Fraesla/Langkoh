@extends('admin.layouts.app')

@section('content')
<div class="judul-halaman">
    <div>
        <h2>Ubah Data Pegawai</h2>
        <p>{{ $user->name }} &middot; {{ $user->email }}</p>
    </div>
</div>

<form method="POST" action="{{ route('admin.users.update', $user) }}" class="panel" style="max-width:820px">
    @csrf @method('PUT')
    <div class="row g-3 tanpa-kotak">
        @foreach ([['name', 'Nama', 'text'], ['email', 'Email', 'email'], ['position', 'Jabatan', 'text'], ['employment_status', 'Status kepegawaian', 'text'],
            ['base_salary', 'Gaji pokok (Rp)', 'number'], ['allowance', 'Tunjangan (Rp)', 'number'], ['bonus', 'Bonus bulanan (Rp)', 'number']] as [$field, $label, $type])
            <div class="col-md-6">
                <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" class="form-control" value="{{ old($field, $user->$field) }}" @if ($type === 'number') min="0" @endif>
            </div>
        @endforeach
        <div class="col-md-6">
            <label class="form-label" for="role">Peran</label>
            <select id="role" name="role" class="form-select">
                @foreach (\App\Models\User::LABELS as $role => $label)
                    <option value="{{ $role }}" @selected($user->role === $role)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="password">Password baru</label>
            <input type="password" id="password" name="password" class="form-control" placeholder="Kosongkan jika tidak diganti" autocomplete="new-password">
        </div>
    </div>

    <div class="mt-4">
        <button class="btn btn-success px-4">Simpan</button>
        <a href="{{ route('admin.users.index') }}" class="btn btn-link">Batal</a>
    </div>
</form>
@endsection
