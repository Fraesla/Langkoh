<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveRequest extends Model
{
    protected $fillable = ['student_id', 'type', 'start_date', 'end_date', 'reason', 'attachment', 'status', 'approved_by'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
