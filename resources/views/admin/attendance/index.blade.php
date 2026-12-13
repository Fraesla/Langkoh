@extends('admin.layouts.app')

@section('content')
<h2 class="mb-3">Absensi Siswa</h2>
@php($canEdit = auth()->user()->hasRole('admin', 'guru'))

<form class="row g-2 mb-3">
    <div class="col-md-3"><input type="date" name="date" class="form-control" value="{{ $date }}"></div>
    <div class="col-md-3">
        <select name="class_id" class="form-select">
            <option value="">Semua kelas</option>
            @foreach ($classes as $class)
                <option value="{{ $class->id }}" @selected(request('class_id') == $class->id)>{{ $class->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-primary">Tampilkan</button></div>
</form>

<div class="table-responsive">
<table class="table table-bordered bg-white align-middle">
    <thead><tr><th>NIS</th><th>Nama</th><th>Kelas</th><th>Masuk</th><th>Pulang</th><th>Status</th><th>Bukti</th>@if ($canEdit)<th>Catat / ubah</th>@endif</tr></thead>
    <tbody>
        @forelse ($students as $student)
            @php($attendance = $student->attendances->first())
            <tr>
                <td>{{ $student->nis }}</td>
                <td>{{ $student->name }}</td>
                <td>{{ $student->schoolClass->name }}</td>
                <td>{{ $attendance?->check_in_at ?? '-' }}</td>
                <td>{{ $attendance?->check_out_at ?? '-' }}</td>
                <td>@if ($attendance)<span class="lencana lencana-{{ $attendance->status }} text-capitalize">{{ $attendance->status }}</span>@else - @endif</td>
                <td class="small text-nowrap">
                    @foreach (['in' => 'Masuk', 'out' => 'Pulang'] as $type => $label)
                        @continue(! $attendance?->{"check_{$type}_at"})
                        @include('partials.proof', ['label' => $label, 'record' => $attendance, 'type' => $type,
                            'url' => route('admin.attendance.proof', [$attendance, $type])])
                    @endforeach
                </td>
                @if ($canEdit)
                    <td class="text-nowrap">
                        @if ($date === today()->toDateString() && ! $attendance?->check_out_at)
                            <form method="POST" action="{{ route('admin.attendance.mark', $student) }}" class="mb-1">
                                @csrf
                                <button class="btn btn-sm btn-success">Catat {{ $attendance?->check_in_at ? 'pulang' : 'datang' }}</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.attendance.store') }}" class="d-flex gap-1">
                            @csrf
                            <input type="hidden" name="student_id" value="{{ $student->id }}">
                            <input type="hidden" name="date" value="{{ $date }}">
                            <select name="status" class="form-select form-select-sm">
                                @foreach (\App\Models\Attendance::STATUSES as $status)
                                    <option value="{{ $status }}" @selected($attendance?->status === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-sm btn-outline-primary">Simpan</button>
                        </form>
                    </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted">Tidak ada siswa.</td></tr>
        @endforelse
    </tbody>
</table>
</div>

<h5 class="mt-4">Ekspor harian (Excel)</h5>
<form action="{{ route('admin.attendance.export') }}" class="row g-2">
    <input type="hidden" name="class_id" value="{{ request('class_id') }}">
    <div class="col-md-3"><input type="date" name="from" class="form-control" value="{{ today()->startOfMonth()->toDateString() }}"></div>
    <div class="col-md-3"><input type="date" name="to" class="form-control" value="{{ today()->toDateString() }}"></div>
    <div class="col-auto"><button class="btn btn-success">Unduh</button></div>
</form>
@endsection
