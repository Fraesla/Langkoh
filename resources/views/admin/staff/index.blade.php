@extends('admin.layouts.app')

@section('content')
<h2 class="mb-3">Presensi Guru</h2>

<form class="row g-2 mb-2 d-print-none">
    <div class="col-md-3"><label class="form-label small mb-0">Rekap dari</label><input type="date" name="from" class="form-control" value="{{ $from }}"></div>
    <div class="col-md-3"><label class="form-label small mb-0">sampai</label><input type="date" name="to" class="form-control" value="{{ $to }}"></div>
    <div class="col-md-3"><label class="form-label small mb-0">Detail tanggal</label><input type="date" name="date" class="form-control" value="{{ $date }}"></div>
    <div class="col-auto align-self-end"><button class="btn btn-primary">Tampilkan</button></div>
</form>
<div class="mb-3 d-print-none">
    <a class="btn btn-success" href="{{ route('admin.staff.export', request()->query()) }}">Unduh Excel</a>
    <button class="btn btn-outline-primary" onclick="window.print()">Cetak / Simpan PDF</button>
</div>

<h5>Rekap {{ $from }} s/d {{ $to }}</h5>
<div class="table-responsive">
<table class="table table-bordered table-sm bg-white">
    <thead><tr><th>Nama</th><th>Hadir</th><th>Terlambat</th><th>Pulang cepat</th><th>Lembur (mnt)</th><th>Izin</th><th>Sakit</th><th>Cuti</th><th>Alpa</th><th>Jam kerja</th></tr></thead>
    <tbody>
        @foreach ($rows as $user)
            <tr><td>{{ $user->name }}</td>
                @foreach (['hadir', 'terlambat', 'pulang_cepat', 'menit_lembur', 'izin', 'sakit', 'cuti', 'alpa', 'jam_kerja'] as $key)<td>{{ $user->totals[$key] }}</td>@endforeach
            </tr>
        @endforeach
    </tbody>
</table>
</div>

<h5 class="mt-4">Detail {{ $date }}</h5>
<div class="table-responsive">
<table class="table table-bordered bg-white align-middle">
    <thead><tr><th>Nama</th><th>Masuk</th><th>Pulang</th><th>Status</th><th>Bukti</th><th>Riwayat koreksi</th>@if (auth()->user()->isAdmin())<th class="d-print-none">Koreksi</th>@endif</tr></thead>
    <tbody>
        @foreach ($rows as $user)
            @php($record = $records->get($user->id))
            <tr>
                <td>{{ $user->name }}</td>
                <td>{{ $record?->check_in_at ?? '-' }}</td>
                <td>{{ $record?->check_out_at ?? '-' }}</td>
                <td class="text-capitalize">{{ $record?->status ?? '-' }}</td>
                <td class="small text-nowrap">
                    @foreach (['in' => 'Masuk', 'out' => 'Pulang'] as $type => $label)
                        @continue(! $record?->{"check_{$type}_at"})
                        @include('partials.proof', ['label' => $label, 'record' => $record, 'type' => $type, 'url' => route('admin.staff.proof', [$record, $type])])
                    @endforeach
                </td>
                <td class="small">
                    @foreach ($record?->changes ?? [] as $change)
                        <div>{{ $change->editor?->name }}: {{ $change->before['status'] ?? 'kosong' }} {{ $change->before['check_in_at'] ?? '' }}
                            &rarr; {{ $change->after['status'] }} {{ $change->after['check_in_at'] ?? '' }} ({{ $change->reason }})</div>
                    @endforeach
                </td>
                @if (auth()->user()->isAdmin())
                    <td class="d-print-none">
                        <details>
                            <summary class="btn btn-sm btn-outline-primary">Koreksi</summary>
                            <form method="POST" action="{{ route('admin.staff.correct') }}" class="mt-2" style="min-width:220px">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $user->id }}">
                                <input type="hidden" name="date" value="{{ $date }}">
                                <select name="status" class="form-select form-select-sm mb-1">
                                    @foreach (\App\Models\StaffAttendance::STATUSES as $s)<option value="{{ $s }}" @selected($record?->status === $s)>{{ ucfirst($s) }}</option>@endforeach
                                </select>
                                <input type="time" name="check_in_at" class="form-control form-control-sm mb-1" value="{{ $record?->check_in_at ? substr($record->check_in_at, 0, 5) : '' }}" aria-label="Jam masuk">
                                <input type="time" name="check_out_at" class="form-control form-control-sm mb-1" value="{{ $record?->check_out_at ? substr($record->check_out_at, 0, 5) : '' }}" aria-label="Jam pulang">
                                <input name="reason" class="form-control form-control-sm mb-1" placeholder="Alasan koreksi" required>
                                <button class="btn btn-sm btn-success">Simpan</button>
                            </form>
                        </details>
                    </td>
                @endif
            </tr>
        @endforeach
    </tbody>
</table>
</div>

<h5 class="mt-4 d-print-none">Pengajuan Izin / Cuti</h5>
<div class="table-responsive d-print-none">
<table class="table table-bordered bg-white align-middle">
    <thead><tr><th>Nama</th><th>Jenis</th><th>Tanggal</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
        @forelse ($leaves as $leave)
            <tr>
                <td>{{ $leave->user->name }}</td>
                <td class="text-capitalize">{{ $leave->type }}</td>
                <td>{{ $leave->start_date }} s/d {{ $leave->end_date }}</td>
                <td>{{ $leave->reason }} @if ($leave->attachment)<a href="{{ route('staff.attachment', $leave) }}">Lampiran</a>@endif</td>
                <td class="text-capitalize">{{ $leave->status }}</td>
                <td>
                    @if ($leave->status === 'menunggu' && $leave->user_id !== auth()->id())
                        <form method="POST" action="{{ route('admin.staff.leaves.decide', $leave) }}" class="d-flex gap-1">
                            @csrf @method('PATCH')
                            <button name="status" value="disetujui" class="btn btn-sm btn-success">Setujui</button>
                            <button name="status" value="ditolak" class="btn btn-sm btn-outline-danger">Tolak</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-muted">Belum ada pengajuan.</td></tr>
        @endforelse
    </tbody>
</table>
</div>
@endsection
