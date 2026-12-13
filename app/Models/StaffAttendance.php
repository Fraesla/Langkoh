<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffAttendance extends Model
{
    public const STATUSES = ['hadir', 'terlambat', 'izin', 'sakit', 'cuti', 'alpa'];

    protected $fillable = ['user_id', 'date', 'check_in_at', 'check_out_at', 'status', 'late_minutes', 'early_minutes',
        'overtime_minutes', 'check_in_lat', 'check_in_lng', 'check_out_lat', 'check_out_lng'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function changes()
    {
        return $this->hasMany(AttendanceChange::class)->latest('id');
    }

    public function proofPath(string $type): string
    {
        return "staff-proofs/{$this->user_id}/{$this->date}-$type.enc";
    }
}
