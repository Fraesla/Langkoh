@extends('admin.layouts.app')

@section('content')
<h2 class="mb-3">Izin / Sakit / Cuti Saya</h2>

<form method="POST" action="{{ route('me.leaves.store') }}" enctype="multipart/form-data" class="row g-2 mb-4">
    @csrf
    <div class="col-md-2">
        <select name="type" class="form-select">
            @foreach (\App\Models\StaffLeave::TYPES as $type)<option value="{{ $type }}">{{ ucfirst($type) }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-3"><input type="date" name="start_date" class="form-control" required></div>
    <div class="col-md-3"><input type="date" name="end_date" class="form-control" required></div>
    <div class="col-md-4"><input type="file" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf"></div>
    <div class="col-md-10"><input name="reason" class="form-control" placeholder="Alasan" required></div>
    <div class="col-auto"><button class="btn btn-success">Ajukan</button></div>
</form>

<div class="table-responsive">
<table class="table table-bordered bg-white">
    <thead><tr><th>Jenis</th><th>Tanggal</th><th>Alasan</th><th>Status</th></tr></thead>
    <tbody>
        @forelse ($leaves as $leave)
            <tr><td class="text-capitalize">{{ $leave->type }}</td><td>{{ $leave->start_date }} s/d {{ $leave->end_date }}</td>
                <td>{{ $leave->reason }} @if ($leave->attachment)<a href="{{ route('staff.attachment', $leave) }}">Lampiran</a>@endif</td>
                <td class="text-capitalize">{{ $leave->status }}</td></tr>
        @empty
            <tr><td colspan="4" class="text-muted">Belum ada pengajuan.</td></tr>
        @endforelse
    </tbody>
</table>
</div>
{{ $leaves->links() }}
@endsection
