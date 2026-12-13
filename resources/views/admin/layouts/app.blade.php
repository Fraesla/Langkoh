<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Langkoh &mdash; Panel Absensi</title>
</head>
<body>
<div class="marawa d-print-none"></div>
<div class="container-fluid">
    <div class="row">
        <nav class="col-md-3 col-lg-2 sidebar p-0 d-print-none">
            <div class="d-flex justify-content-between align-items-center d-md-block px-3 py-2 pt-md-3">
                <a href="{{ route('admin.dashboard') }}" class="merek">
                    <img src="{{ asset('img/icon-192.png') }}" alt="" width="56" height="56">
                    <span>
                        <span class="merek-nama">LANGKOH</span>
                        <span class="merek-tagline">Langkah saketek,<br>Masa Depan Gadang</span>
                    </span>
                </a>
                <button type="button" class="btn btn-sm btn-ameh d-md-none" onclick="document.getElementById('menu').classList.toggle('d-none')">Menu</button>
            </div>
            <div id="menu" class="d-none d-md-block">
                <div class="pengguna">
                    <span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <div>
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ \App\Models\User::LABELS[auth()->user()->role] }}</small>
                    </div>
                </div>
                <div class="songket mb-2"></div>
                @php
                    $role = auth()->user()->role;
                    // Menu dikelompokkan menurut siapa yang diurus: [route, label, peran yang boleh]
                    $groups = [
                        'Admin' => [
                            ['admin.users.index', 'Guru & Akun', ['admin']],
                            ['admin.messages.index', 'Pesan WhatsApp', ['admin']],
                            ['admin.settings.index', 'Pengaturan', ['admin']],
                            ['kiosk', 'Buka Kiosk', ['admin']],
                        ],
                        'Guru' => [
                            ['admin.teachers.index', 'Data Guru', ['admin']],
                            // Khusus guru: admin tidak ikut absensi
                            ['me.presence', 'Presensi Saya', ['guru']],
                            ['me.leaves', 'Izin / Cuti Saya', ['guru']],
                            ['me.payslips', 'Slip Gaji Saya', ['guru']],
                            ['admin.staff.index', 'Presensi Guru', ['admin', 'kepala']],
                            ['admin.schedules.index', 'Jadwal & Shift', ['admin']],
                            ['admin.payroll.index', 'Gaji & Kinerja', ['admin', 'kepala']],
                        ],
                        'Siswa' => [
                            ['admin.students.index', 'Data Siswa', ['admin']],
                            ['admin.classes.index', 'Kelas', ['admin']],
                            ['admin.attendance.index', 'Absensi Siswa', ['admin', 'guru', 'kepala']],
                            ['admin.leaves.index', 'Izin Siswa', ['admin', 'guru']],
                            ['admin.reports.students', 'Laporan Siswa', ['admin', 'guru', 'kepala']],
                        ],
                    ];
                    // Ikon garis sederhana (isi <svg>) untuk tiap menu utama
                    $icons = [
                        'Dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
                        'Admin' => '<path d="M12 3l8 3v6c0 4.5-3.2 7.8-8 9-4.8-1.2-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
                        'Guru' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/>',
                        'Siswa' => '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c0 1.5 2.700 3 6 3s6-1.5 6-3v-5"/><path d="M22 9v6"/>',
                        'Keluar' => '<path d="M10 4H5v16h5"/><path d="M15 8l4 4-4 4"/><path d="M19 12H9"/>',
                        // Ikon submenu, kuncinya nama route
                        'admin.users.index' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-5.5 6.500-5.5s6.5 2 6.5 5.500"/><path d="M16 5a3.500 3.500 0 0 1 0 6.500M17.500 15c2.500.5 4 2.300 4 5"/>',
                        'admin.messages.index' => '<path d="M21 12a8.500 8.500 0 0 1-12.600 7.400L3 21l1.600-5.400A8.500 8.500 0 1 1 21 12z"/><path d="M8.500 12h.01M12.500 12h.01M16.500 12h.01"/>',
                        'admin.settings.index' => '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
                        'kiosk' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 21h8M12 16v5"/>',
                        'admin.teachers.index' => '<path d="M3 4h18M4 4v10a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1V4"/><circle cx="12" cy="8.500" r="2"/><path d="M9 15c.3-2 1.500-3 3-3s2.700 1 3 3M9 21l3-6 3 6"/>',
                        'me.presence' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.500 2"/>',
                        'me.leaves' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18M9 15h6"/>',
                        'me.payslips' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
                        'admin.staff.index' => '<circle cx="9" cy="8" r="3.500"/><path d="M3 20c0-3.500 2.700-5.500 6-5.500 1 0 2 .2 2.800.6"/><path d="M14 17l2.500 2.500L21 15"/>',
                        'admin.schedules.index' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18M8 14h.01M12 14h.01M16 14h.01M8 17.500h.01M12 17.500h.01"/>',
                        'admin.payroll.index' => '<rect x="2.500" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.500"/><path d="M6 12h.01M18 12h.01"/>',
                        'admin.students.index' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2.500"/><path d="M5.500 16.500c.5-2 2-3 3.500-3s3 1 3.500 3M15 9h3M15 13h3"/>',
                        'admin.classes.index' => '<path d="M4 21V5a2 2 0 0 1 2-2h9v18M15 8h3a2 2 0 0 1 2 2v11M2.500 21h19"/><path d="M11.500 12h.01"/>',
                        'admin.attendance.index' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4a3 3 0 0 1 6 0M9 13l2 2 4-4"/>',
                        'admin.leaves.index' => '<path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z"/><path d="M14 3v5h5M12 11v6M9 14h6"/>',
                        'admin.reports.students' => '<path d="M4 4v16h16"/><path d="M8 16v-4M12.500 16V8M17 16v-6"/>',
                    ];
                    $icon = fn (string $name) => new \Illuminate\Support\HtmlString(
                        '<svg class="ikon" viewBox="0 0 24 24" aria-hidden="true">'.$icons[$name].'</svg>');
                @endphp
                <ul class="nav flex-column menu-utama pb-3">
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => request()->routeIs('admin.dashboard')]) href="{{ route('admin.dashboard') }}">{{ $icon('Dashboard') }}<span>Dashboard</span></a>
                    </li>
                    @foreach ($groups as $group => $items)
                        @php($items = array_filter($items, fn ($item) => in_array($role, $item[2], true)))
                        @continue(! $items)
                        {{-- Kelompok berisi halaman yang sedang dibuka langsung terbuka --}}
                        @php($open = collect($items)->contains(fn ($item) => request()->routeIs(\Illuminate\Support\Str::replaceEnd('.index', '.*', $item[0]))))
                        <li class="nav-item">
                            <details class="menu-grup" @if ($open) open @endif>
                                <summary class="nav-link">
                                    {{ $icon($group) }}<span>{{ $group }}</span>
                                    <span class="jumlah">{{ count($items) }}</span>
                                    <svg class="panah" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                                </summary>
                                <ul class="nav flex-column submenu">
                                    @foreach ($items as [$route, $label])
                                        <li class="nav-item">
                                            <a @class(['nav-link', 'active' => request()->routeIs($route)]) href="{{ route($route) }}"><span class="kotak">{{ $icon($route) }}</span><span>{{ $label }}</span></a>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        </li>
                    @endforeach
                    <li class="nav-item">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="nav-link keluar btn btn-link text-decoration-none w-100 text-start">{{ $icon('Keluar') }}<span>Kalua / Keluar</span></button>
                        </form>
                    </li>
                </ul>
            </div>
        </nav>

        <main class="col-md-9 col-lg-10 p-3 p-md-4">
            @if (session('success'))
                <div class="alert alert-success d-print-none">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger d-print-none">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger d-print-none">{{ $errors->first() }}</div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
