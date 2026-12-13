@extends('admin.layouts.app')

@section('content')
<h2 class="mb-3">Slip Gaji Saya</h2>
<table class="table table-bordered bg-white">
    <thead><tr><th>Periode</th><th>Diterima</th><th></th></tr></thead>
    <tbody>
        @forelse ($slips as $slip)
            <tr><td>{{ $slip->period }}</td><td>Rp {{ number_format($slip->total(), 0, ',', '.') }}</td>
                <td><a href="{{ route('slip', $slip) }}" class="btn btn-sm btn-outline-primary">Lihat / cetak</a></td></tr>
        @empty
            <tr><td colspan="3" class="text-muted">Belum ada slip yang disahkan.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection
