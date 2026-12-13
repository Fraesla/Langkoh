<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $fillable = ['date', 'description'];

    public static function isSchoolDay(CarbonInterface $date): bool
    {
        return in_array($date->dayOfWeekIso, config('attendance.school_days'), true)
            && ! static::where('date', $date->toDateString())->exists();
    }
}
