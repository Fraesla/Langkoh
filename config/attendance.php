<?php

return [
    // Jarak Euclidean maksimum agar wajah dianggap cocok. Makin kecil makin ketat.
    'threshold' => (float) env('FACE_THRESHOLD', 0.5),

    // false = mode uji coba: hari libur dan jam absen diabaikan, tidak ada tanda alpa.
    'schedule_enabled' => (bool) env('ATTENDANCE_SCHEDULE', true),

    // Hari sekolah, format ISO: 1 = Senin ... 7 = Minggu
    'school_days' => [1, 2, 3, 4, 5],
];
