@extends('admin.layouts.app')

@section('content')
@php
    $done = (bool) $record?->check_out_at;
    // Garis waktu: jam kerja, jadwal mengajar hari ini, dan absen yang sudah tercatat
    $points = [[$shift['start'], 'Jam masuk'], [$shift['end'], 'Jam pulang']];
    foreach ($lessons->where('day', now()->dayOfWeekIso) as $lesson) {
        $points[] = [$lesson->start, "{$lesson->subject} ({$lesson->schoolClass->name})"];
    }
    if ($record?->check_in_at) $points[] = [$record->check_in_at, 'Anda masuk'];
    if ($record?->check_out_at) $points[] = [$record->check_out_at, 'Anda pulang'];
@endphp

<section class="dash-hero mb-3">
    <div>
        <h2 class="mb-1">Presensi Saya</h2>
        <div>{{ \App\Models\TeacherShift::DAYS[now()->dayOfWeekIso] }}, {{ now()->format('d-m-Y') }}</div>
        <div class="d-flex flex-wrap gap-2 mt-2">
            <span class="badge text-bg-light">Jam kerja {{ substr($shift['start'], 0, 5) }}&ndash;{{ substr($shift['end'], 0, 5) }}</span>
            @unless ($shift['workday']) <span class="badge text-bg-warning">Hari libur, dihitung lembur</span> @endunless
        </div>
    </div>
    <div class="text-md-end">
        <div id="jam" class="dash-jam" data-seconds="{{ (int) now()->secondsSinceMidnight() }}">{{ now()->format('H:i:s') }}</div>
        <small>Waktu server</small>
    </div>
</section>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <section class="panel h-100">
            @if (! $done)
                <div class="kamera mb-3">
                    <video id="video" autoplay muted playsinline></video>
                    <span class="sudut kiri-atas"></span><span class="sudut kanan-atas"></span>
                    <span class="sudut kiri-bawah"></span><span class="sudut kanan-bawah"></span>
                    <span class="garis-pindai"></span>
                </div>
                <div id="info" class="alert alert-info text-center mb-3" role="status">Membuka kamera...</div>
                <button id="absen" class="btn btn-success btn-lg w-100" disabled data-url="{{ route('me.presence.record') }}"
                        data-action="{{ $record?->check_in_at ? 'pulang' : 'masuk' }}">
                    Absen {{ $record?->check_in_at ? 'Pulang' : 'Masuk' }}
                </button>
            @else
                <div class="h-100 d-flex flex-column align-items-center justify-content-center text-center py-5">
                    <span class="selesai mb-3">&#10003;</span>
                    <h5>Presensi hari ini sudah lengkap</h5>
                    <p class="text-muted mb-0">Terima kasih, sampai jumpa besok.</p>
                </div>
            @endif
        </section>
    </div>

    <div class="col-lg-6 d-flex flex-column gap-3">
        <section class="panel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Status Hari Ini</h5>
                <span class="lencana lencana-{{ $record?->status ?? 'belum' }}">{{ ucfirst($record?->status ?? 'belum absen') }}</span>
            </div>
            <div class="row g-3 text-center">
                @foreach (['Jam masuk' => $record?->check_in_at, 'Jam pulang' => $record?->check_out_at] as $label => $time)
                    <div class="col-6">
                        <div class="jam-kotak">
                            <div class="small text-muted">{{ $label }}</div>
                            <div class="fs-3 fw-bold">{{ $time ? substr($time, 0, 5) : '--:--' }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="panel flex-grow-1">
            @include('partials.garis-waktu', ['points' => $points, 'reload' => true])
        </section>
    </div>
</div>

<h5>Riwayat</h5>
<div class="table-responsive">
<table class="table table-bordered bg-white align-middle">
    <thead><tr><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Status</th><th>Terlambat</th><th>Pulang cepat</th><th>Lembur</th></tr></thead>
    <tbody>
        @forelse ($history as $row)
            <tr><td>{{ \Illuminate\Support\Carbon::parse($row->date)->format('d-m-Y') }}</td><td>{{ $row->check_in_at ?? '-' }}</td><td>{{ $row->check_out_at ?? '-' }}</td>
                <td><span class="lencana lencana-{{ $row->status }}">{{ ucfirst($row->status) }}</span></td>
                <td>{{ $row->late_minutes }} mnt</td><td>{{ $row->early_minutes }} mnt</td><td>{{ $row->overtime_minutes }} mnt</td></tr>
        @empty
            <tr><td colspan="7" class="text-muted">Belum ada riwayat.</td></tr>
        @endforelse
    </tbody>
</table>
</div>

<h5 class="mt-4">Jadwal Mengajar Saya</h5>
<div class="table-responsive">
<table class="table table-bordered bg-white align-middle">
    <thead><tr><th>Hari</th><th>Jam</th><th>Mata pelajaran</th><th>Kelas</th></tr></thead>
    <tbody>
        @forelse ($lessons as $lesson)
            <tr><td>{{ \App\Models\TeacherShift::DAYS[$lesson->day] }}</td><td>{{ substr($lesson->start, 0, 5) }}&ndash;{{ substr($lesson->end, 0, 5) }}</td>
                <td>{{ $lesson->subject }}</td><td>{{ $lesson->schoolClass->name }}</td></tr>
        @empty
            <tr><td colspan="4" class="text-muted">Belum ada jadwal.</td></tr>
        @endforelse
    </tbody>
</table>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/face-camera.js') }}"></script>
    <script src="{{ asset('js/presence.js') }}"></script>
    <script src="{{ asset('js/dashboard.js') }}?v={{ filemtime(public_path('js/dashboard.js')) }}"></script>
@endpush
