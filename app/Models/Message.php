<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = ['student_id', 'phone', 'type', 'body', 'status', 'error', 'sent_at'];

    protected $casts = ['sent_at' => 'datetime'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
