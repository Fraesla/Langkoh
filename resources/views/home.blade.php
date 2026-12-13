<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Langkoh &mdash; Absensi Wajah</title>
</head>
<body class="latar beranda d-flex flex-column">
    <div class="marawa"></div>
    <div class="percik" aria-hidden="true">
        @for ($i = 0; $i < 14; $i++)
            <i style="left:{{ ($i * 37 + 5) % 100 }}%; animation-delay:-{{ $i * 1.3 }}s; animation-duration:{{ 10 + $i % 5 * 2 }}s"></i>
        @endfor
    </div>

    <main class="container my-auto py-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-6 text-center">
                <div class="muncul"><div class="ayun">@include('partials.gonjong')</div></div>
                <h1 class="display-3 fw-bold mt-3 mb-1 judul-kilau muncul" style="--tunda:.15s">LANGKOH</h1>
                <p class="tagline fs-4 muncul" style="--tunda:.3s">&ldquo;Langkah saketek, Masa Depan Gadang&rdquo;</p>
                <p class="lead fs-6 mb-4 muncul" style="--tunda:.45s">Salamaik datang di sistem absensi sekolah dengan scan wajah.</p>
                <div class="muncul" style="--tunda:.6s">
                    <a href="{{ auth()->check() ? (auth()->user()->role === 'kiosk' ? route('kiosk') : route('admin.dashboard')) : route('login') }}"
                       class="btn btn-ameh btn-lg px-5 denyut">{{ auth()->check() ? 'Lanjutkan' : 'Masuak / Login' }}</a>
                </div>
            </div>

            <div class="col-lg-6 muncul" style="--tunda:.4s">
                <section class="panel text-dark">
                    <div class="text-center mb-3">
                        <div class="small text-muted">Waktu sekarang</div>
                        <div id="jam" class="dash-jam" data-seconds="{{ (int) now()->secondsSinceMidnight() }}">{{ now()->format('H:i:s') }}</div>
                        <div class="small">{{ \App\Models\TeacherShift::DAYS[now()->dayOfWeekIso] }}, {{ now()->format('d-m-Y') }}</div>
                    </div>
                    @include('partials.garis-waktu', ['points' => $points, 'reload' => true])
                </section>
            </div>
        </div>
    </main>

    <div class="songket berjalan"></div>
    <script src="{{ asset('js/dashboard.js') }}?v={{ filemtime(public_path('js/dashboard.js')) }}"></script>
</body>
</html>
