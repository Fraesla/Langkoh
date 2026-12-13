<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Login &mdash; Langkoh</title>
</head>
<body class="masuk">
    <div class="marawa"></div>
    <div class="row g-0 masuk-isi">
        <section class="col-lg-6 latar masuk-kiri d-none d-lg-flex flex-column text-center">
            <div class="percik" aria-hidden="true">
                @for ($i = 0; $i < 10; $i++)
                    <i style="left:{{ ($i * 37 + 5) % 100 }}%; animation-delay:-{{ $i * 1.7 }}s; animation-duration:{{ 10 + $i % 5 * 2 }}s"></i>
                @endfor
            </div>
            <div class="my-auto px-4 py-2">
                <div class="d-flex align-items-center justify-content-center gap-3 mb-2 muncul">
                    <img src="{{ asset('img/icon-192.png') }}" alt="" width="60" height="60" class="masuk-logo ayun">
                    <div class="text-start">
                        <h1 class="mb-0 judul-kilau">LANGKOH</h1>
                        <div class="small">Sistem Presensi Siswa dan Guru</div>
                    </div>
                </div>
                <div class="row g-2 mx-auto mb-2 masuk-fitur">
                    @foreach ([
                        ['Wajah &amp; Kartu QR', 'Absensi cepat di kiosk', '<path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3"/><path d="M9 10h.01M15 10h.01M9 15c1.800 1.300 4.200 1.300 6 0"/>'],
                        ['Dalam Radius', 'Hanya di area sekolah', '<path d="M12 21s-7-6-7-11a7 7 0 0 1 14 0c0 5-7 11-7 11z"/><circle cx="12" cy="10" r="2.500"/>'],
                        ['Info Orang Tua', 'WhatsApp datang &amp; pulang', '<path d="M21 12a8.500 8.500 0 0 1-12.600 7.400L3 21l1.600-5.400A8.500 8.500 0 1 1 21 12z"/>'],
                    ] as [$title, $text, $path])
                        <div class="col-4 muncul" style="--tunda:{{ 0.15 + $loop->index * 0.12 }}s">
                            <div class="fitur h-100 text-center">
                                <svg class="ikon mb-1" viewBox="0 0 24 24" aria-hidden="true">{!! $path !!}</svg>
                                <strong class="d-block">{!! $title !!}</strong>
                                <small>{!! $text !!}</small>
                            </div>
                        </div>
                    @endforeach
                </div>
                <section class="panel masuk-waktu text-dark text-start mx-auto muncul" style="--tunda:.55s">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-muted">Waktu sekarang</div>
                            <div class="small fw-semibold">{{ \App\Models\TeacherShift::DAYS[now()->dayOfWeekIso] }}, {{ now()->format('d-m-Y') }}</div>
                        </div>
                        <div id="jam" class="dash-jam" data-seconds="{{ (int) now()->secondsSinceMidnight() }}">{{ now()->format('H:i:s') }}</div>
                    </div>
                    @include('partials.garis-waktu', ['points' => $points, 'reload' => true])
                </section>
                <div class="muncul" style="--tunda:.7s">@include('partials.ilustrasi')</div>
            </div>
            <div class="songket berjalan"></div>
        </section>

        <main class="col-lg-6 masuk-kanan d-flex align-items-center justify-content-center p-3">
            <div class="kartu px-4 py-3 w-100 muncul" style="--tunda:.2s">
                <a href="{{ route('home') }}" class="kembali">
                    <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                    Kembali ke Beranda
                </a>

                <div class="text-center my-3">
                    <img src="{{ asset('img/icon-192.png') }}" alt="" width="56" height="56" class="masuk-logo mb-2 d-lg-none">
                    <h2 class="mb-0">Salamaik Datang</h2>
                    <p class="text-muted small mb-0">Silakan masuak ka akun Anda</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ url('/login') }}">
                    @csrf
                    <label class="form-label" for="email">Email</label>
                    <div class="input-group masuk-input mb-3">
                        <span class="input-group-text"><svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.500 7l8.500 6 8.500-6"/></svg></span>
                        <input type="email" id="email" name="email" class="form-control form-control-lg fs-6"
                               placeholder="Masukkan email Anda" value="{{ old('email') }}" autocomplete="username" required autofocus>
                    </div>

                    <label class="form-label" for="password">Password</label>
                    <div class="input-group masuk-input mb-3">
                        <span class="input-group-text"><svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg></span>
                        <input type="password" id="password" name="password" class="form-control form-control-lg fs-6"
                               placeholder="Masukkan password" autocomplete="current-password" required>
                        <button type="button" id="toggle" class="btn btn-outline-secondary" aria-pressed="false">Lihat</button>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember">
                        <label class="form-check-label" for="remember">Ingat saya</label>
                    </div>
                    <button class="btn btn-success btn-lg fs-6 w-100 denyut">Masuk ke Akun</button>
                </form>

                <button type="button" id="unduh" class="btn btn-outline-success w-100 mt-2">Download Aplikasi</button>
                <div id="cara" class="alert alert-info small mt-2 mb-0" role="status" hidden></div>

                <details class="text-center small text-muted mt-2">
                    <summary>Butuh bantuan?</summary>
                    Lupa password atau belum punya akun? Hubungi admin sekolah.
                </details>
                <hr class="my-2">
                <p class="text-center tagline small mb-0">&ldquo;Langkah saketek, Masa Depan Gadang&rdquo;</p>
            </div>
        </main>
    </div>

    <div id="pasang" class="pasang" role="dialog" aria-label="Pasang aplikasi" hidden>
        <div class="kartu p-4 text-center">
            <img src="{{ asset('img/icon-192.png') }}" alt="" width="72" height="72" class="rounded-4 mx-auto mb-2">
            <h4>Langkoh</h4>
            <p class="text-muted">Pasang aplikasi untuk akses lebih cepat, bisa di HP maupun laptop.</p>
            <button id="pasang-ya" class="btn btn-success w-100 mb-2">Pasang Aplikasi</button>
            <button id="pasang-nanti" class="btn btn-link text-muted">Nanti saja</button>
        </div>
    </div>

    <script src="{{ asset('js/login.js') }}"></script>
    <script src="{{ asset('js/dashboard.js') }}?v={{ filemtime(public_path('js/dashboard.js')) }}"></script>
</body>
</html>
