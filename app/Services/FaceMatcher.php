<?php

namespace App\Services;

use App\Models\FaceDescriptor;
use App\Models\Student;

class FaceMatcher
{
    /**
     * Cari siswa aktif dengan wajah paling mirip.
     *
     * @return array{student_id: ?int, distance: ?float} student_id null jika melewati ambang batas
     */
    public function match(array $input, ?int $exceptStudentId = null): array
    {
        $bestId = null;
        $best = null;

        $rows = FaceDescriptor::whereIn('student_id', Student::where('is_active', true)->select('id'))
            ->when($exceptStudentId, fn ($q) => $q->where('student_id', '!=', $exceptStudentId))
            ->cursor();

        foreach ($rows as $row) {
            $distance = $this->distance($row->descriptor, $input);
            if ($best === null || $distance < $best) {
                $best = $distance;
                $bestId = $row->student_id;
            }
        }

        $matched = $best !== null && $best <= config('attendance.threshold');

        return ['student_id' => $matched ? $bestId : null, 'distance' => $best];
    }

    /** Jarak Euclidean antara dua descriptor */
    private function distance(array $a, array $b): float
    {
        $sum = 0.0;
        foreach ($a as $i => $value) {
            $sum += ($value - $b[$i]) ** 2;
        }

        return sqrt($sum);
    }
}
