<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeacherShift extends Model
{
    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    protected $fillable = ['user_id', 'day', 'start', 'end'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
