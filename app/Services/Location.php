<?php

namespace App\Services;

use App\Models\AttendanceSetting;

class Location
{
    public const RULES = [
        'latitude'  => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
        'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
    ];

    /** Pesan penolakan, atau null jika lokasi boleh. Radius hanya diperiksa bila titik sekolah sudah diisi. */
    public static function problem(array $data): ?string
    {
        $setting = AttendanceSetting::current();
        if ($setting->latitude === null) {
            return null;
        }
        if (! isset($data['latitude'])) {
            return 'Lokasi tidak terbaca. Izinkan akses lokasi di browser.';
        }

        $meters = $setting->distanceTo($data['latitude'], $data['longitude']);

        return $meters > $setting->radius ? 'Di luar radius sekolah ('.round($meters).' m).' : null;
    }
}
