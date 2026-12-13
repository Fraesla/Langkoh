<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSetting extends Model
{
    protected $fillable = ['check_in_start', 'late_after', 'check_out_start', 'latitude', 'longitude', 'radius',
        'school_year', 'semester', 'staff_in', 'staff_out', 'deduct_late', 'deduct_early', 'deduct_absent', 'overtime_rate'];

    protected $attributes = [
        'radius' => 200, 'school_year' => '2026/2027', 'semester' => 'Ganjil', 'staff_in' => '07:00:00', 'staff_out' => '14:00:00',
        'deduct_late' => 0, 'deduct_early' => 0, 'deduct_absent' => 0, 'overtime_rate' => 0,
    ];

    /** Jarak (meter) titik ke sekolah dengan rumus haversine. */
    public function distanceTo(float $latitude, float $longitude): float
    {
        $lat = deg2rad($latitude - (float) $this->latitude);
        $lng = deg2rad($longitude - (float) $this->longitude);
        $h = sin($lat / 2) ** 2 + cos(deg2rad((float) $this->latitude)) * cos(deg2rad($latitude)) * sin($lng / 2) ** 2;

        return 2 * 6371000 * asin(min(1, sqrt($h)));
    }

    /** Titik garis waktu siswa: [jam, keterangan]. */
    public function studentPoints(): array
    {
        return [
            [$this->check_in_start, 'Absen masuk dibuka'],
            [$this->late_after, 'Batas terlambat'],
            [$this->check_out_start, 'Jam pulang'],
        ];
    }

    public static function current(): self
    {
        return static::firstOrCreate([], [
            'check_in_start'  => '06:00:00',
            'late_after'      => '07:00:00',
            'check_out_start' => '14:00:00',
        ]);
    }
}
