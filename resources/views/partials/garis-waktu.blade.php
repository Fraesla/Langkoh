@php
    // Garis waktu jadwal. $points: daftar [jam, keterangan]; jam yang sama digabung.
    $timeline = collect($points)->groupBy(fn ($point) => substr($point[0], 0, 5))
        ->map(fn ($group) => $group->pluck(1)->join(', '))->sortKeys();
    $seconds = fn (string $t) => strtotime("1970-01-01 $t UTC");
    $nowSeconds = $seconds(now()->format('H:i:s'));
    $at = $timeline->keys()->map($seconds);
    // Rentang garis selalu mencakup jam sekarang
    $start = max(0, min($at->min(), $nowSeconds) - 3600);
    $end = min(86400, max($at->max(), $nowSeconds) + 3600);
    $percent = fn (int $s) => round(($s - $start) / ($end - $start) * 100, 2);
    $nextTime = $timeline->keys()->first(fn ($t) => $seconds($t) > $nowSeconds);
@endphp
<div class="d-flex justify-content-between flex-wrap gap-2">
    <h5 class="mb-0">Jadwal Hari Ini</h5>
    <span class="small text-muted">{{ $nextTime ? "Berikutnya: {$timeline[$nextTime]} ($nextTime)" : 'Semua jadwal hari ini sudah lewat' }}</span>
</div>

<div class="garis-waktu" aria-hidden="true" data-start="{{ $start }}" data-end="{{ $end }}" data-reload="{{ $reload ? 1 : 0 }}">
    <div class="isi" style="width:{{ $percent($nowSeconds) }}%"></div>
    @foreach ($timeline as $time => $label)
        <span class="titik" style="left:{{ $percent($seconds($time)) }}%"></span>
    @endforeach
    <span class="kini" style="left:{{ $percent($nowSeconds) }}%"><span>{{ now()->format('H:i') }}</span></span>
</div>

<ol class="langkah">
    @foreach ($timeline as $time => $label)
        <li data-at="{{ $seconds($time) }}" @class(['lewat' => $seconds($time) <= $nowSeconds, 'berikut' => $time === $nextTime])>
            <strong>{{ $time }}</strong>
            <span>{{ $label }}</span>
        </li>
    @endforeach
</ol>
