<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Kiosk Absensi &mdash; Langkoh</title>
</head>
<body class="latar kiosk">
    <div class="marawa"></div>
    <header class="kiosk-kepala container">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset('img/icon-192.png') }}" alt="" width="52" height="52" class="rounded-3">
            <div>
                <h1 class="mb-0">LANGKOH</h1>
                <div class="tagline">Langkah saketek, Masa Depan Gadang</div>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn btn-sm btn-outline-light">Kalua / Keluar</button>
        </form>
    </header>

    <main class="container kiosk-isi">
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-7">
                <div class="kamera">
                    <video id="video" autoplay muted playsinline></video>
                    <span class="sudut kiri-atas"></span><span class="sudut kanan-atas"></span>
                    <span class="sudut kiri-bawah"></span><span class="sudut kanan-bawah"></span>
                    <span class="garis-pindai"></span>
                </div>
            </div>

            <div class="col-lg-5 d-flex flex-column gap-3">
                <section class="kaca text-center">
                    <div id="jam" class="kiosk-jam" data-seconds="{{ (int) now()->secondsSinceMidnight() }}">{{ now()->format('H:i:s') }}</div>
                    <div>{{ \App\Models\TeacherShift::DAYS[now()->dayOfWeekIso] }}, {{ now()->format('d-m-Y') }}</div>
                    @unless (config('attendance.schedule_enabled'))
                        <span class="badge text-bg-warning mt-2">Mode uji coba: jadwal absen dimatikan</span>
                    @endunless
                </section>

                <section class="kaca text-center flex-grow-1 d-flex flex-column justify-content-center">
                    <div id="info" class="alert alert-secondary fs-4 mb-3" role="status">Memuat...</div>
                    <div class="progress" role="progressbar" aria-label="Proses scan" aria-valuemin="0" aria-valuemax="100" style="height:18px">
                        <div id="bar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width:0">0%</div>
                    </div>
                    <p id="hint" class="small mt-2 mb-0"></p>
                </section>

                <section class="kaca">
                    <div class="row g-2 small">
                        <div class="col-6 cara"><strong>Scan wajah</strong><span>Lihat ke kamera sampai bar penuh</span></div>
                        <div class="col-6 cara"><strong>Kartu QR</strong><span>Tunjukkan kartu ke kamera</span></div>
                    </div>
                </section>
            </div>
        </div>
    </main>
    <div class="songket"></div>

    <script src="{{ asset('vendor/face-api/face-api.js') }}"></script>
    <script src="{{ asset('vendor/qr/jsQR.js') }}"></script>
    <script src="{{ asset('js/face-camera.js') }}"></script>
    <script src="{{ asset('js/kiosk.js') }}"></script>
</body>
</html>
