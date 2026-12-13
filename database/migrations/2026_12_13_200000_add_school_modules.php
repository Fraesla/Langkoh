<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('position')->nullable();           // jabatan
            $t->string('employment_status')->nullable();  // tetap, honorer, kontrak
            $t->unsignedInteger('base_salary')->default(0);
            $t->unsignedInteger('allowance')->default(0);
            $t->unsignedInteger('bonus')->default(0);
        });

        Schema::table('students', function (Blueprint $t) {
            $t->string('qr_token', 40)->nullable()->unique();
            $t->string('photo')->nullable();
        });
        foreach (DB::table('students')->pluck('id') as $id) {
            DB::table('students')->where('id', $id)->update(['qr_token' => Str::random(32)]);
        }

        Schema::table('attendance_settings', function (Blueprint $t) {
            $t->string('school_year')->default('2026/2027');
            $t->string('semester')->default('Ganjil');
            $t->time('staff_in')->default('07:00:00');
            $t->time('staff_out')->default('14:00:00');
            $t->unsignedInteger('deduct_late')->default(0);   // per kejadian
            $t->unsignedInteger('deduct_early')->default(0);  // per kejadian
            $t->unsignedInteger('deduct_absent')->default(0); // per hari alpa
            $t->unsignedInteger('overtime_rate')->default(0); // per jam
        });

        Schema::create('teacher_shifts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('day'); // 1 = Senin
            $t->time('start');
            $t->time('end');
            $t->timestamps();
            $t->unique(['user_id', 'day']);
        });

        Schema::create('teaching_schedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $t->string('subject');
            $t->unsignedTinyInteger('day');
            $t->time('start');
            $t->time('end');
            $t->timestamps();
        });

        Schema::create('staff_attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->time('check_in_at')->nullable();
            $t->time('check_out_at')->nullable();
            $t->string('status'); // hadir|terlambat|izin|sakit|cuti|alpa
            $t->unsignedInteger('late_minutes')->default(0);
            $t->unsignedInteger('early_minutes')->default(0);
            $t->unsignedInteger('overtime_minutes')->default(0);
            foreach (['check_in_lat', 'check_in_lng', 'check_out_lat', 'check_out_lng'] as $column) {
                $t->decimal($column, 10, 7)->nullable();
            }
            $t->timestamps();
            $t->unique(['user_id', 'date']);
        });

        Schema::create('attendance_changes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('staff_attendance_id')->constrained()->cascadeOnDelete();
            $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->json('before');
            $t->json('after');
            $t->string('reason');
            $t->timestamps();
        });

        Schema::create('staff_leaves', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type'); // izin|sakit|cuti
            $t->date('start_date');
            $t->date('end_date');
            $t->text('reason');
            $t->string('attachment')->nullable();
            $t->string('status')->default('menunggu');
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('payslips', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('period', 7); // 2026-12
            foreach (['base_salary', 'allowance', 'bonus', 'overtime', 'deduction'] as $column) {
                $t->unsignedInteger($column)->default(0);
            }
            $t->integer('adjustment')->default(0);
            $t->string('note')->nullable();
            $t->json('detail');
            $t->string('status')->default('draf'); // draf|disahkan
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'period']);
        });

        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('phone')->nullable();
            $t->string('type'); // datang|pulang|belum_hadir|alpa|pengumuman
            $t->text('body');
            $t->string('status')->default('antre'); // antre|terkirim|simulasi|gagal
            $t->string('error')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['messages', 'payslips', 'staff_leaves', 'attendance_changes', 'staff_attendances',
            'teaching_schedules', 'teacher_shifts'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('attendance_settings', fn (Blueprint $t) => $t->dropColumn(['school_year', 'semester', 'staff_in',
            'staff_out', 'deduct_late', 'deduct_early', 'deduct_absent', 'overtime_rate']));
        Schema::table('students', function (Blueprint $t) {
            $t->dropUnique(['qr_token']);
            $t->dropColumn(['qr_token', 'photo']);
        });
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['position', 'employment_status', 'base_salary', 'allowance', 'bonus']));
    }
};
