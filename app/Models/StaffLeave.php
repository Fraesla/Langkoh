<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffLeave extends Model
{
    public const TYPES = ['izin', 'sakit', 'cuti'];

    protected $fillable = ['user_id', 'type', 'start_date', 'end_date', 'reason', 'attachment', 'status', 'decided_by'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
