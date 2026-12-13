@extends('admin.layouts.app')

@section('content')
@php($days = \App\Models\TeacherShift::DAYS)
<h2 class="mb-1">Shift Guru</h2>
<p class="text-muted">Guru tanpa shift pada suatu hari memakai jam kerja umum di menu Pengaturan.</p>

<form method="POST" action="{{ route('admin.schedules.shift.store') }}" class="row g-2 mb-3">
    @csrf
    <div class="col-md-4"><select name="user_id" class="form-select" required>
        <option value="">Pilih guru</option>
        @foreach ($teachers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
    </select></div>
    <div class="col-md-2"><select name="day" class="form-select">@foreach ($days as $n => $d)<option value="{{ $n }}">{{ $d }}</option>@endforeach</select></div>
    <div class="col-md-2"><input type="time" name="start" class="form-control" required aria-label="Jam mulai"></div>
    <div class="col-md-2"><input type="time" name="end" class="form-control" required aria-label="Jam selesai"></div>
    <div class="col-auto"><button class="btn btn-success">Simpan</button></div>
</form>

<table class="table table-bordered bg-white align-middle">
    @forelse ($shifts as $shift)
        <tr><td>{{ $shift->user->name }}</td><td>{{ $days[$shift->day] }}</td><td>{{ substr($shift->start, 0, 5) }}&ndash;{{ substr($shift->end, 0, 5) }}</td>
            <td><form method="POST" action="{{ route('admin.schedules.shift.destroy', $shift) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>
    @empty
        <tr><td class="text-muted">Belum ada shift khusus.</td></tr>
    @endforelse
</table>

<h2 class="mt-4 mb-3">Jadwal Mengajar</h2>
<form method="POST" action="{{ route('admin.schedules.lesson.store') }}" class="row g-2 mb-3">
    @csrf
    <div class="col-md-3"><select name="user_id" class="form-select" required>
        <option value="">Pilih guru</option>
        @foreach ($teachers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
    </select></div>
    <div class="col-md-2"><select name="school_class_id" class="form-select" required>
        <option value="">Kelas</option>
        @foreach ($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
    </select></div>
    <div class="col-md-3"><input name="subject" class="form-control" placeholder="Mata pelajaran" required></div>
    <div class="col-md-2"><select name="day" class="form-select">@foreach ($days as $n => $d)<option value="{{ $n }}">{{ $d }}</option>@endforeach</select></div>
    <div class="col-md-2"><input type="time" name="start" class="form-control" required aria-label="Jam mulai"></div>
    <div class="col-md-2"><input type="time" name="end" class="form-control" required aria-label="Jam selesai"></div>
    <div class="col-auto"><button class="btn btn-success">Tambah</button></div>
</form>

<table class="table table-bordered bg-white align-middle">
    @forelse ($lessons as $lesson)
        <tr><td>{{ $days[$lesson->day] }}</td><td>{{ substr($lesson->start, 0, 5) }}&ndash;{{ substr($lesson->end, 0, 5) }}</td><td>{{ $lesson->user->name }}</td>
            <td>{{ $lesson->subject }}</td><td>{{ $lesson->schoolClass->name }}</td>
            <td><form method="POST" action="{{ route('admin.schedules.lesson.destroy', $lesson) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>
    @empty
        <tr><td class="text-muted">Belum ada jadwal mengajar.</td></tr>
    @endforelse
</table>
@endsection
