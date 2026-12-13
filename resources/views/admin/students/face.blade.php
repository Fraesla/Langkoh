@extends('admin.layouts.app')

@section('content')
<h2 class="mb-1">Daftar Wajah</h2>
<p class="text-muted">{{ $student->name }} ({{ $student->nis }}) &mdash; {{ $student->face_descriptors_count }} sampel tersimpan</p>

@if (! $student->is_active)
    <div class="alert alert-warning">Siswa tidak aktif, wajah tidak bisa didaftarkan.</div>
@else
    <video id="video" autoplay muted playsinline class="rounded bg-dark w-100 mb-3"
           style="max-width:480px; transform:scaleX(-1)"></video>
    <div class="progress mb-3" role="progressbar" aria-label="Proses scan wajah" aria-valuemin="0" aria-valuemax="100" style="height:24px; max-width:480px">
        <div id="bar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width:0">0%</div>
    </div>
    <div id="info" class="alert alert-info">Memuat...</div>

    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" id="consent">
        <label class="form-check-label" for="consent">
            Orang tua/wali sudah memberi persetujuan tertulis untuk merekam data dan foto wajah siswa ini.
        </label>
    </div>

    <button id="capture" class="btn btn-success" disabled data-url="{{ route('admin.students.face.store', $student) }}">
        Mulai Scan
    </button>
@endif

@if ($student->face_descriptors_count)
    <form method="POST" action="{{ route('admin.students.face.destroy', $student) }}" class="d-inline"
          onsubmit="return confirm('Hapus data wajah siswa ini?')">
        @csrf @method('DELETE')
        <button class="btn btn-outline-danger">Hapus Data Wajah</button>
    </form>
@endif
<a href="{{ route('admin.students.index') }}" class="btn btn-link">Kembali</a>

@if ($student->face_descriptors_count)
    <h4 class="mt-4">Data Wajah Tersimpan</h4>
    <p class="text-muted">
        Persetujuan dicatat: {{ $student->consent_at?->format('d-m-Y H:i') ?? '-' }}.
        Angka ciri wajah dan foto disimpan terenkripsi, hanya bisa dilihat admin.
    </p>
    @if ($student->photoPaths())
        <details class="mb-3">
            <summary class="btn btn-success">Lihat Foto Hasil Scan</summary>
            <div class="row g-3 mt-1">
                @foreach ($student->photoPaths() as $path)
                    <figure class="col-sm-4 mb-0">
                        <img src="{{ route('admin.students.face.photo', [$student, $loop->iteration]) }}?v={{ $student->consent_at?->timestamp }}"
                             alt="Foto sampel {{ $loop->iteration }}" class="img-fluid rounded border">
                        <figcaption class="text-center">Sampel {{ $loop->iteration }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </details>
    @else
        <p class="alert alert-warning">Belum ada foto. Klik Mulai Scan untuk mendaftar ulang.</p>
    @endif

    <table class="table table-bordered bg-white align-middle">
        <thead>
            <tr><th>Sampel</th><th>Waktu daftar</th><th>Ciri wajah</th></tr>
        </thead>
        <tbody>
            @foreach ($student->faceDescriptors as $face)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $face->created_at->format('d-m-Y H:i:s') }}</td>
                    <td>
                        <details>
                            <summary>{{ count($face->descriptor) }} angka</summary>
                            <code class="d-block text-break">{{ implode(', ', array_map(fn ($v) => number_format($v, 3), $face->descriptor)) }}</code>
                        </details>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h4 class="mt-4">Riwayat Scan Dikenali</h4>
    <table class="table table-bordered bg-white">
        <thead>
            <tr><th>Waktu scan</th><th>Jarak (makin kecil makin mirip, batas {{ config('attendance.threshold') }})</th></tr>
        </thead>
        <tbody>
            @forelse ($scans as $scan)
                <tr>
                    <td>{{ $scan->created_at->format('d-m-Y H:i:s') }}</td>
                    <td>{{ number_format($scan->distance, 3) }}</td>
                </tr>
            @empty
                <tr><td colspan="2" class="text-muted">Belum pernah dikenali di kiosk.</td></tr>
            @endforelse
        </tbody>
    </table>
@endif
@endsection

@if ($student->is_active)
    @push('scripts')
        <script src="{{ asset('vendor/face-api/face-api.js') }}"></script>
        <script src="{{ asset('js/face-camera.js') }}"></script>
        <script src="{{ asset('js/enroll.js') }}"></script>
    @endpush
@endif
