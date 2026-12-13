@extends('admin.layouts.app')

@section('content')
@php($rp = fn ($v) => number_format($v, 0, ',', '.'))
<h2 class="mb-3">Kinerja &amp; Slip Gaji</h2>

<form class="row g-2 mb-2 d-print-none">
    <div class="col-md-3"><input type="month" name="period" class="form-control" value="{{ $period }}"></div>
    <div class="col-auto"><button class="btn btn-primary">Tampilkan</button></div>
</form>

<div class="d-flex flex-wrap gap-2 mb-3 d-print-none">
    @if (auth()->user()->isAdmin())
        <form method="POST" action="{{ route('admin.payroll.generate') }}">
            @csrf <input type="hidden" name="period" value="{{ $period }}">
            <button class="btn btn-success">Hitung dari presensi</button>
        </form>
    @endif
    @if (auth()->user()->role === 'kepala')
        <form method="POST" action="{{ route('admin.payroll.approve') }}" onsubmit="return confirm('Sahkan semua slip draf periode ini? Setelah disahkan tidak bisa diubah.')">
            @csrf <input type="hidden" name="period" value="{{ $period }}">
            <button class="btn btn-success">Sahkan gaji periode ini</button>
        </form>
    @endif
    <a class="btn btn-outline-primary" href="{{ route('admin.payroll.export', ['period' => $period]) }}">Unduh Excel</a>
    <button class="btn btn-outline-primary" onclick="window.print()">Cetak / Simpan PDF</button>
</div>

<div class="table-responsive">
<table class="table table-bordered table-sm bg-white align-middle">
    <thead><tr><th>Nama</th><th>Hadir / Telat / Alpa</th><th>Pokok</th><th>Tunjangan</th><th>Bonus</th><th>Lembur</th><th>Potongan</th><th>Penyesuaian</th><th>Diterima</th><th>Status</th><th class="d-print-none"></th></tr></thead>
    <tbody>
        @forelse ($slips as $slip)
            <tr>
                <td>{{ $slip->user->name }}</td>
                <td>{{ $slip->detail['hadir'] }} / {{ $slip->detail['terlambat'] }} / {{ $slip->detail['alpa'] }}</td>
                @foreach ([$slip->base_salary, $slip->allowance, $slip->bonus, $slip->overtime, $slip->deduction] as $value)<td class="text-end">{{ $rp($value) }}</td>@endforeach
                <td>
                    @if (auth()->user()->isAdmin() && $slip->status === 'draf')
                        <form method="POST" action="{{ route('admin.payroll.update', $slip) }}" class="d-flex gap-1">
                            @csrf @method('PATCH')
                            <input type="number" name="adjustment" value="{{ $slip->adjustment }}" class="form-control form-control-sm" style="width:110px" aria-label="Penyesuaian">
                            <input name="note" value="{{ $slip->note }}" class="form-control form-control-sm" style="width:120px" placeholder="Catatan">
                            <button class="btn btn-sm btn-outline-primary">OK</button>
                        </form>
                    @else
                        {{ $rp($slip->adjustment) }}
                    @endif
                </td>
                <td class="text-end fw-bold">{{ $rp($slip->total()) }}</td>
                <td class="text-capitalize">{{ $slip->status }}</td>
                <td class="d-print-none"><a href="{{ route('slip', $slip) }}" class="btn btn-sm btn-outline-success">Slip</a></td>
            </tr>
        @empty
            <tr><td colspan="11" class="text-muted">Belum dihitung untuk periode ini.</td></tr>
        @endforelse
        @if ($slips->isNotEmpty())
            <tr class="fw-bold"><td colspan="8">Total</td><td class="text-end">{{ $rp($slips->sum->total()) }}</td><td colspan="2"></td></tr>
        @endif
    </tbody>
</table>
</div>
@endsection
