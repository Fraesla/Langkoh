@extends('admin.layouts.app')

@section('content')
<h2 class="mb-3">Izin / Sakit</h2>

<form method="POST" action="{{ route('admin.leaves.store') }}" enctype="multipart/form-data" class="row g-2 mb-4">
    @csrf
    <div class="col-md-4">
        <select name="student_id" class="form-select" required>
            <option value="">Pilih siswa</option>
            @foreach ($students as $student)
                <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->nis }})</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><select name="type" class="form-select"><option value="izin">Izin</option><option value="sakit">Sakit</option></select></div>
    <div class="col-md-3"><input type="date" name="start_date" class="form-control" required></div>
    <div class="col-md-3"><input type="date" name="end_date" class="form-control" required></div>
    <div class="col-md-6"><input name="reason" class="form-control" placeholder="Alasan" required></div>
    <div class="col-md-4"><input type="file" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf"></div>
    <div class="col-auto"><button class="btn btn-success">Ajukan</button></div>
</form>

<table class="table table-bordered bg-white align-middle">
    <thead><tr><th>Siswa</th><th>Jenis</th><th>Tanggal</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
        @forelse ($leaves as $leave)
            <tr>
                <td>{{ $leave->student->name }} <small class="text-muted">{{ $leave->student->schoolClass->name }}</small></td>
                <td class="text-capitalize">{{ $leave->type }}</td>
                <td>{{ $leave->start_date }} s/d {{ $leave->end_date }}</td>
                <td>
                    {{ $leave->reason }}
                    @if ($leave->attachment)
                        <a href="{{ route('admin.leaves.attachment', $leave) }}">Lampiran</a>
                    @endif
                </td>
                <td class="text-capitalize">{{ $leave->status }}</td>
                <td>
                    @if ($leave->status === 'menunggu')
                        <form method="POST" action="{{ route('admin.leaves.decide', $leave) }}" class="d-flex gap-1">
                            @csrf @method('PATCH')
                            <button name="status" value="disetujui" class="btn btn-sm btn-success">Setujui</button>
                            <button name="status" value="ditolak" class="btn btn-sm btn-outline-danger">Tolak</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted">Belum ada pengajuan.</td></tr>
        @endforelse
    </tbody>
</table>
{{ $leaves->links() }}
@endsection
