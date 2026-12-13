<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('guru');
        });

        Schema::create('school_classes', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->unsignedTinyInteger('grade');
            $t->foreignId('homeroom_teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('students', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_class_id')->constrained();
            $t->string('nis')->unique();
            $t->string('name');
            $t->string('parent_phone')->nullable();
            $t->timestamp('consent_at')->nullable();   // persetujuan orang tua
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('face_descriptors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->text('descriptor');                    // 128 angka, terenkripsi
            $t->timestamps();
        });

        Schema::create('attendance_settings', function (Blueprint $t) {
            $t->id();
            $t->time('check_in_start');
            $t->time('late_after');
            $t->time('check_out_start');
            $t->timestamps();
        });

        Schema::create('holidays', function (Blueprint $t) {
            $t->id();
            $t->date('date')->unique();
            $t->string('description');
            $t->timestamps();
        });

        Schema::create('attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->time('check_in_at')->nullable();
            $t->time('check_out_at')->nullable();
            $t->string('status');                      // hadir|terlambat|izin|sakit|alpa
            $t->float('distance')->nullable();
            $t->timestamps();
            $t->unique(['student_id', 'date']);
        });

        Schema::create('leave_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->string('type');                        // izin|sakit
            $t->date('start_date');
            $t->date('end_date');
            $t->text('reason');
            $t->string('attachment')->nullable();
            $t->string('status')->default('menunggu'); // menunggu|disetujui|ditolak
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('scan_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $t->string('result');
            $t->float('distance')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['scan_logs', 'leave_requests', 'attendances', 'holidays', 'attendance_settings',
            'face_descriptors', 'students', 'school_classes'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role'));
    }
};
