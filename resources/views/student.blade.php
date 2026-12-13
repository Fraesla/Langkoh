<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Dashboard Siswa &mdash; Langkoh</title>
</head>
<body class="latar">
    @php
        $today = $attendances->firstWhere('date', today()->toDateString());
        $total = $attendances->count();
        $present = $attendances->whereIn('status', ['hadir', 'terlambat'])->count();
        $rate = $total ? (int) round($present / $total * 100) : 0;
    @endphp
    <div class="marawa"></div>
    <div class="container py-4" style="max-width:820px">
        <section class="kartu p-4 mb-3">
            <div class="d-flex align-items-center flex-wrap gap-3">
                <span class="avatar avatar-besar">{{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}</span>
                <div class="me-auto">
                    <h2 class="mb-1">{{ $student->name }}</h2>
                    <span class="lencana">NIS {{ $student->nis }}</span>
                    <span class="lencana">Kelas {{ $student->schoolClass?->name ?? '-' }}</span>
                </div>
                <div class="text-center">
                    <div class="small text-muted mb-1">Status hari ini</div>
                    <span class="lencana fs-6 lencana-{{ $today?->status ?? 'belum' }}">{{ ucfirst($today?->status ?? 'belum absen') }}</span>
                </div>
            </div>
            <div class="row g-3 text-center mt-1">
                @foreach (['Jam masuk' => $today?->check_in_at, 'Jam pulang' => $today?->check_out_at] as $label => $time)
                    <div class="col-6">
                        <div class="jam-kotak">
                            <div class="small text-muted">{{ $label }}</div>
                            <div class="fs-3 fw-bold">{{ $time ? substr($time, 0, 5) : '--:--' }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="panel text-dark mb-3">
            <div class="text-center mb-3">
                <div class="small text-muted">Waktu sekarang</div>
                <div id="jam" class="dash-jam" data-seconds="{{ (int) now()->secondsSinceMidnight() }}">{{ now()->format('H:i:s') }}</div>
                <div class="small">{{ \App\Models\TeacherShift::DAYS[now()->dayOfWeekIso] }}, {{ now()->format('d-m-Y') }}</div>
            </div>
            @include('partials.garis-waktu', ['points' => $points, 'reload' => false])
        </section>

        <div class="row g-2 mb-3 text-center">
            @foreach (\App\Models\Attendance::STATUSES as $status)
                <div class="col">
                    <div class="angka angka-{{ $status }} text-dark px-1">
                        <div class="nilai">{{ $attendances->where('status', $status)->count() }}</div>
                        <div class="small text-capitalize">{{ $status }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <section class="panel text-dark mb-3">
            <div class="d-flex justify-content-between mb-2">
                <strong>Tingkat kehadiran</strong>
                <strong>{{ $rate }}% <span class="fw-normal text-muted small">({{ $present }} dari {{ $total }} catatan)</span></strong>
            </div>
            <div class="progress" role="progressbar" aria-label="Tingkat kehadiran" aria-valuenow="{{ $rate }}" aria-valuemin="0" aria-valuemax="100" style="height:12px">
                <div class="progress-bar bg-success" style="width:{{ $rate }}%"></div>
            </div>
        </section>

        <section class="panel text-dark mb-3">
            <h5>Riwayat Absensi</h5>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($attendances as $attendance)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($attendance->date)->format('d-m-Y') }}</td>
                                <td>{{ $attendance->check_in_at ?? '-' }}</td>
                                <td>{{ $attendance->check_out_at ?? '-' }}</td>
                                <td><span class="lencana lencana-{{ $attendance->status }}">{{ ucfirst($attendance->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">Belum ada catatan absensi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="text-center">
            <a href="{{ route('kiosk') }}" class="btn btn-ameh btn-lg px-4">Kembali ke Kiosk</a>
        </div>
    </div>

    <script src="{{ asset('js/dashboard.js') }}?v={{ filemtime(public_path('js/dashboard.js')) }}"></script>
</body>
</html>
