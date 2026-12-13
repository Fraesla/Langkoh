<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Student extends Model
{
    protected $fillable = ['school_class_id', 'nis', 'name', 'parent_phone', 'consent_at', 'is_active', 'qr_token', 'photo'];

    protected $hidden = ['qr_token'];

    protected $casts = ['consent_at' => 'datetime', 'is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(fn (Student $student) => $student->qr_token ??= Str::random(32));
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function faceDescriptors()
    {
        return $this->hasMany(FaceDescriptor::class);
    }

    /** Folder foto wajah di disk privat (storage/app/private), tidak bisa diakses lewat URL publik. */
    public function photoDirectory(): string
    {
        return "faces/{$this->id}";
    }

    public function photoPaths(): array
    {
        return Storage::disk('local')->files($this->photoDirectory());
    }

    /** Hapus seluruh data wajah: angka ciri, foto daftar, foto bukti absen, dan catatan persetujuan. */
    public function clearFaceData(): void
    {
        $this->faceDescriptors()->delete();
        Storage::disk('local')->deleteDirectory($this->photoDirectory());
        Storage::disk('local')->deleteDirectory("proofs/{$this->id}");
        $this->update(['consent_at' => null]);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    /** Admin dan kepala sekolah melihat semua siswa; guru hanya siswa di kelas yang ia walikan. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->hasRole('admin', 'kepala')) {
            $query->whereHas('schoolClass', fn ($q) => $q->where('homeroom_teacher_id', $user->id));
        }
    }
}
