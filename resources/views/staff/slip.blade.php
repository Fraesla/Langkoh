@extends('admin.layouts.app')

@section('content')
@php($rp = fn ($v) => 'Rp '.number_format($v, 0, ',', '.'))
<div style="max-width:640px">
    <h2 class="mb-0">Slip Gaji {{ $slip->period }}</h2>
    <p>{{ $slip->user->name }} &middot; {{ $slip->user->position ?? 'Guru / Staf' }} &middot; {{ $slip->user->employment_status }}</p>

    <table class="table table-bordered bg-white">
        @foreach (['Gaji pokok' => $slip->base_salary, 'Tunjangan' => $slip->allowance, 'Bonus' => $slip->bonus, 'Lembur' => $slip->overtime,
            'Potongan' => -$slip->deduction, 'Penyesuaian' => $slip->adjustment] as $label => $value)
            <tr><td>{{ $label }}</td><td class="text-end">{{ $rp($value) }}</td></tr>
        @endforeach
        <tr class="fw-bold"><td>Diterima</td><td class="text-end">{{ $rp($slip->total()) }}</td></tr>
    </table>
    @if ($slip->note)<p>Catatan: {{ $slip->note }}</p>@endif

    <p class="small">
        Hadir {{ $slip->detail['hadir'] }} &middot; Terlambat {{ $slip->detail['terlambat'] }} &middot; Pulang cepat {{ $slip->detail['pulang_cepat'] }}
        &middot; Izin {{ $slip->detail['izin'] }} &middot; Sakit {{ $slip->detail['sakit'] }} &middot; Cuti {{ $slip->detail['cuti'] }}
        &middot; Alpa {{ $slip->detail['alpa'] }} &middot; Lembur {{ $slip->detail['menit_lembur'] }} menit
    </p>
    <p>
        @if ($slip->status === 'disahkan')
            Disahkan oleh {{ $slip->approver?->name }} pada {{ $slip->approved_at->format('d-m-Y') }}.
        @else
            <strong>DRAF, belum disahkan.</strong>
        @endif
    </p>
    <button class="btn btn-success d-print-none" onclick="window.print()">Cetak / Simpan PDF</button>
</div>
@endsection
