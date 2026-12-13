<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    public const STATUSES = ['hadir', 'terlambat', 'izin', 'sakit', 'alpa'];

    protected $fillable = ['student_id', 'date', 'check_in_at', 'check_out_at', 'status', 'distance',
        'check_in_lat', 'check_in_lng', 'check_out_lat', 'check_out_lng'];

    /** Lokasi foto bukti di disk privat; $type = 'in' atau 'out'. */
    public function proofPath(string $type): string
    {
        return "proofs/{$this->student_id}/{$this->date}-$type.enc";
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
