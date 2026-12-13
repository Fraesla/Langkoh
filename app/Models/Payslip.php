<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payslip extends Model
{
    protected $fillable = ['user_id', 'period', 'base_salary', 'allowance', 'bonus', 'overtime', 'deduction',
        'adjustment', 'note', 'detail', 'status', 'approved_by', 'approved_at'];

    protected $casts = ['detail' => 'array', 'approved_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function total(): int
    {
        return max(0, $this->base_salary + $this->allowance + $this->bonus + $this->overtime - $this->deduction + $this->adjustment);
    }
}
