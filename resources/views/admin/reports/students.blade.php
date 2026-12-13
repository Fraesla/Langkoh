@extends('admin.layouts.app')

@section('content')
<h2 class="mb-1">Laporan Kehadiran Siswa</h2>
<p class="text-muted">Periode {{ $from }} s/d {{ $to }}</p>

@php
    $semesterStart = now()->month >= 7 ? now()->startOfYear()->addMonths(6) : now()->startOfYear();
    $presets = ['Hari ini' => today(), 'Bulan ini' => today()->startOfMonth(), 'Semester ini' => $semesterStart];
@endphp
<div class="d-print-none">
    <div class="mb-2">
        @foreach ($presets as $label => $start)
            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.reports.students', ['from' => $start->toDateString(), 'to' => today()->toDateString(), 'class_id' => request('class_id')]) }}">{{ $label }}</a>
        @endforeach
    </div>
    <form class="row g-2 mb-3">
        <div class="col-md-3"><input type="date" name="from" class="form-control" value="{{ $from }}"></div>
        <div class="col-md-3"><input type="date" name="to" class="form-control" value="{{ $to }}"></div>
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
    <a class="btn btn-success mb-3" href="{{ route('admin.reports.students.export', request()->query()) }}">Unduh Excel</a>
    <button class="btn btn-outline-primary mb-3" onclick="window.print()">Cetak / Simpan PDF</button>
</div>

<div class="table-responsive">
<table class="table table-bordered bg-white">
    <thead><tr><th>NIS</th><th>Nama</th><th>Kelas</th>@foreach (\App\Models\Attendance::STATUSES as $s)<th>{{ ucfirst($s) }}</th>@endforeach</tr></thead>
    <tbody>
        @forelse ($rows as $student)
            <tr @class(['table-warning' => $student->totals['alpa'] >= 3])>
                <td>{{ $student->nis }}</td><td>{{ $student->name }}</td><td>{{ $student->schoolClass->name }}</td>
                @foreach ($student->totals as $total)<td>{{ $total }}</td>@endforeach
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted">Tidak ada siswa.</td></tr>
        @endforelse
    </tbody>
</table>
</div>
<p class="small text-muted">Baris berwarna: alpa 3 hari atau lebih pada periode ini.</p>
@endsection
