@extends('admin.layouts.app')

@section('content')
<h2 class="mb-3">Pengaturan Sekolah</h2>
<form method="POST" action="{{ route('admin.settings.update') }}" class="row g-2 mb-5">
    @csrf @method('PUT')
    @foreach (['check_in_start' => 'Absen dibuka', 'late_after' => 'Terlambat setelah', 'check_out_start' => 'Mulai jam pulang'] as $field => $label)
        <div class="col-md-3">
            <label class="form-label">{{ $label }}</label>
            <input type="time" name="{{ $field }}" class="form-control" value="{{ substr($setting->$field, 0, 5) }}" required>
        </div>
    @endforeach
    <div class="col-12 mt-4"><h5 class="mb-0">Tahun Ajaran</h5></div>
    <div class="col-md-3"><label class="form-label">Tahun ajaran</label><input name="school_year" class="form-control" value="{{ old('school_year', $setting->school_year) }}" required></div>
    <div class="col-md-3"><label class="form-label">Semester</label>
        <select name="semester" class="form-select">
            @foreach (['Ganjil', 'Genap'] as $semester)<option @selected($setting->semester === $semester)>{{ $semester }}</option>@endforeach
        </select>
    </div>

    <div class="col-12 mt-4"><h5 class="mb-0">Jam Kerja &amp; Gaji Guru</h5></div>
    @foreach (['staff_in' => 'Jam masuk guru', 'staff_out' => 'Jam pulang guru'] as $field => $label)
        <div class="col-md-3"><label class="form-label">{{ $label }}</label><input type="time" name="{{ $field }}" class="form-control" value="{{ substr($setting->$field, 0, 5) }}" required></div>
    @endforeach
    <div class="w-100"></div>
    @foreach (['deduct_late' => 'Potongan per terlambat', 'deduct_early' => 'Potongan per pulang cepat', 'deduct_absent' => 'Potongan per hari alpa', 'overtime_rate' => 'Upah lembur per jam'] as $field => $label)
        <div class="col-md-3"><label class="form-label">{{ $label }} (Rp)</label><input type="number" min="0" name="{{ $field }}" class="form-control" value="{{ $setting->$field }}" required></div>
    @endforeach

    <div class="col-12 mt-4">
        <h5 class="mb-0">Lokasi Sekolah</h5>
        <p class="text-muted small mb-0">Kosongkan latitude dan longitude jika radius tidak ingin diperiksa.</p>
    </div>
    <div class="col-md-3">
        <label class="form-label" for="latitude">Latitude</label>
        <input type="number" step="any" id="latitude" name="latitude" class="form-control" value="{{ old('latitude', $setting->latitude) }}">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="longitude">Longitude</label>
        <input type="number" step="any" id="longitude" name="longitude" class="form-control" value="{{ old('longitude', $setting->longitude) }}">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="radius">Radius (meter)</label>
        <input type="number" min="20" max="5000" id="radius" name="radius" class="form-control" value="{{ old('radius', $setting->radius ?? 200) }}">
    </div>
    <div class="col-md-3 align-self-end">
        <button type="button" class="btn btn-outline-primary" onclick="navigator.geolocation.getCurrentPosition(
            p => { latitude.value = p.coords.latitude.toFixed(7); longitude.value = p.coords.longitude.toFixed(7) },
            e => alert('Lokasi tidak terbaca: ' + e.message), { enableHighAccuracy: true })">Pakai lokasi saya</button>
    </div>
    <div class="col-12"><button class="btn btn-success">Simpan</button></div>
</form>

<h2 class="mb-3">Hari Libur</h2>
<form method="POST" action="{{ route('admin.holidays.store') }}" class="row g-2 mb-3">
    @csrf
    <div class="col-md-3"><input type="date" name="date" class="form-control" required></div>
    <div class="col-md-5"><input name="description" class="form-control" placeholder="Keterangan" required></div>
    <div class="col-auto"><button class="btn btn-success">Tambah</button></div>
</form>

<table class="table table-bordered bg-white align-middle">
    @forelse ($holidays as $holiday)
        <tr>
            <td>{{ $holiday->date }}</td>
            <td>{{ $holiday->description }}</td>
            <td>
                <form method="POST" action="{{ route('admin.holidays.destroy', $holiday) }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td class="text-muted">Belum ada hari libur.</td></tr>
    @endforelse
</table>
@endsection
