<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceChange extends Model
{
    protected $fillable = ['staff_attendance_id', 'changed_by', 'before', 'after', 'reason'];

    protected $casts = ['before' => 'array', 'after' => 'array'];

    public function editor()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
