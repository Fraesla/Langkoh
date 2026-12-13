@extends('admin.layouts.app')

@section('content')
@php
    $now = now();
    $hour = $now->hour;
    $greeting = $hour < 11 ? 'pagi' : ($hour < 15 ? 'siang' : ($hour < 18 ? 'sore' : 'malam'));
    $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $dateText = \App\Models\TeacherShift::DAYS[$now->dayOfWeekIso].', '.$now->day.' '.$months[$now->month].' '.$now->year;

    $recorded = $today->only(['hadir', 'terlambat'])->sum();
    $rate = $totalStudents ? (int) round($recorded / $totalStudents * 100) : 0;
@endphp

<section class="dash-hero mb-3">
    <div>
        <h2 class="mb-1">Salamaik {{ $greeting }}, {{ auth()->user()->name }}</h2>
        <div>{{ $dateText }}</div>
        <div class="d-flex flex-wrap gap-2 mt-2">
            <span class="badge {{ $schoolDay ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $schoolDay ? 'Hari sekolah' : 'Hari libur' }}</span>
            @unless (config('attendance.schedule_enabled'))
                <span class="badge text-bg-warning">Mode uji coba: jadwal tidak diberlakukan</span>
            @endunless
        </div>
    </div>
    <div class="text-md-end">
        <div id="jam" class="dash-jam" data-seconds="{{ (int) $now->secondsSinceMidnight() }}">{{ $now->format('H:i:s') }}</div>
        <small>Waktu server</small>
    </div>
</section>

<section class="panel mb-3">
    @include('partials.garis-waktu', ['points' => $points, 'reload' => true])
</section>

<div class="row g-3 mb-3">
    @foreach (\App\Models\Attendance::STATUSES as $status)
        <div class="col-6 col-md">
            <div class="angka angka-{{ $status }}">
                <div class="nilai">{{ $today[$status] ?? 0 }}</div>
                <div class="text-capitalize">{{ $status }}</div>
            </div>
        </div>
    @endforeach
</div>

<section class="panel mb-3">
    <div class="d-flex justify-content-between">
        <h5 class="mb-2">Kehadiran Siswa</h5>
        <strong>{{ $recorded }} dari {{ $totalStudents }} siswa ({{ $rate }}%)</strong>
    </div>
    <div class="progress" role="progressbar" aria-label="Persentase kehadiran siswa" aria-valuenow="{{ $rate }}" aria-valuemin="0" aria-valuemax="100" style="height:12px">
        <div class="progress-bar bg-success" style="width:{{ $rate }}%"></div>
    </div>
</section>

@isset($staffTotal)
    <div class="row g-3 mb-3">
        @foreach ([
            ['Guru hadir', "$staffToday / $staffTotal", route('admin.staff.index')],
            ['Izin pegawai menunggu', $pendingLeaves, route('admin.staff.index')],
            ['Pesan WhatsApp gagal', $failedMessages, auth()->user()->isAdmin() ? route('admin.messages.index', ['status' => 'gagal']) : null],
        ] as [$label, $value, $link])
            <div class="col-md-4">
                <div class="angka">
                    <div class="nilai">{{ $value }}</div>
                    @if ($link) <a href="{{ $link }}">{{ $label }} &rarr;</a> @else <div>{{ $label }}</div> @endif
                </div>
            </div>
        @endforeach
    </div>
@endisset

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <section class="panel h-100">
            <h5>Aktivitas Terbaru</h5>
            <ul class="aktivitas">
                @forelse ($activities as $activity)
                    <li>
                        <time>{{ substr($activity['time'], 0, 5) }}</time>
                        <div><strong>{{ $activity['student']->name }}</strong> <span class="text-muted small">{{ $activity['student']->schoolClass->name }}</span><br>
                            <span class="small">{{ $activity['label'] }}</span></div>
                    </li>
                @empty
                    <li class="text-muted">Belum ada absensi hari ini.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <div class="col-lg-6">
        @isset($lessons)
            <section class="panel mb-3">
                <h5>Presensi Saya Hari Ini</h5>
                <p class="mb-2">Masuk: <strong>{{ $mine?->check_in_at ?? '-' }}</strong> &middot; Pulang: <strong>{{ $mine?->check_out_at ?? '-' }}</strong></p>
                @foreach ($lessons as $lesson)
                    <div class="small">{{ substr($lesson->start, 0, 5) }}&ndash;{{ substr($lesson->end, 0, 5) }} {{ $lesson->subject }} ({{ $lesson->schoolClass->name }})</div>
                @endforeach
                <a href="{{ route('me.presence') }}" class="btn btn-sm btn-success mt-2">{{ $mine?->check_out_at ? 'Lihat riwayat' : 'Absen sekarang' }}</a>
            </section>
        @endisset

        <section class="panel mb-3">
            <h5>Siswa Belum Tercatat</h5>
            @forelse ($missing as $student)
                <div class="d-flex justify-content-between border-bottom py-1"><span>{{ $student->name }}</span><span class="text-muted">{{ $student->schoolClass->name }}</span></div>
            @empty
                <div class="text-muted">Semua siswa sudah tercatat.</div>
            @endforelse
        </section>

        <section class="panel">
            <h5>Sering Alpa Bulan Ini (3 kali atau lebih)</h5>
            @forelse ($frequentAbsent as $student)
                <div class="d-flex justify-content-between border-bottom py-1"><span>{{ $student->name }} ({{ $student->schoolClass->name }})</span><strong>{{ $student->alpa_count }} hari</strong></div>
            @empty
                <div class="text-muted">Tidak ada.</div>
            @endforelse
        </section>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/dashboard.js') }}?v={{ filemtime(public_path('js/dashboard.js')) }}"></script>
@endpush
