<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaceDescriptor extends Model
{
    protected $fillable = ['student_id', 'descriptor'];

    protected $hidden = ['descriptor'];

    // Data biometrik disimpan terenkripsi dengan APP_KEY
    protected $casts = ['descriptor' => 'encrypted:array'];
}
