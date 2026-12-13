@extends('admin.layouts.app')

@section('content')
<div class="d-print-none mb-3">
    <h2>Kartu Siswa QR</h2>
    <button class="btn btn-success" onclick="window.print()">Cetak / Simpan PDF</button>
    <a href="{{ route('admin.students.index') }}" class="btn btn-link">Kembali</a>
</div>

<div class="d-flex flex-wrap gap-3">
    @forelse ($students as $student)
        <div class="kartu-siswa">
            <strong>KARTU SISWA &middot; LANGKOH</strong>
            @if ($student->photo)
                <img src="{{ route('admin.students.photo', $student) }}" alt="" class="foto">
            @endif
            <div class="qr" data-qr="LANGKOH:{{ $student->qr_token }}"></div>
            <div class="fw-bold">{{ $student->name }}</div>
            <div class="small">NIS {{ $student->nis }} &middot; {{ $student->schoolClass->name }}</div>
        </div>
    @empty
        <p class="text-muted">Tidak ada siswa aktif.</p>
    @endforelse
</div>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/qr/qrcode.js') }}"></script>
    <script>
        document.querySelectorAll('[data-qr]').forEach((el) => {
            const code = qrcode(0, 'M');
            code.addData(el.dataset.qr);
            code.make();
            el.innerHTML = code.createSvgTag({ cellSize: 4, margin: 8, scalable: true });
        });
    </script>
@endpush
