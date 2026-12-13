<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        Http::fake();
        $this->travelTo('2026-12-14 06:30:00');
    }

    private function token(string $role): array
    {
        $this->app['auth']->forgetGuards();
        $token = $this->postJson('/api/login', ['email' => "$role@langkoh.test", 'password' => 'password'])->assertOk()->json('token');

        return ['Authorization' => "Bearer $token"];
    }

    public function test_login_and_access_by_role(): void
    {
        $this->getJson('/api/jadwal')->assertOk()->assertJsonCount(3, 'points');
        $this->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/login', ['email' => 'admin@langkoh.test', 'password' => 'salah'])->assertUnprocessable();

        $admin = $this->token('admin');
        $this->getJson('/api/dashboard', $admin)->assertOk()->assertJsonPath('teachers.total', 1);
        $this->getJson('/api/presensi', $admin)->assertForbidden(); // admin tidak ikut absensi

        $guru = $this->token('guru');
        $this->getJson('/api/guru', $guru)->assertForbidden();
        $this->getJson('/api/slip', $guru)->assertOk();
        $this->postJson('/api/izin', ['type' => 'izin', 'start_date' => '2026-12-15', 'end_date' => '2026-12-15', 'reason' => 'Keperluan'], $guru)->assertCreated();
        $this->getJson('/api/izin', $guru)->assertJsonCount(1, 'data');

        $this->postJson('/api/logout', [], $guru)->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/me', $guru)->assertUnauthorized();
    }

    public function test_admin_manages_teachers_students_and_attendance(): void
    {
        $admin = $this->token('admin');

        $this->postJson('/api/guru', ['name' => 'Guru Api', 'email' => 'api@langkoh.test', 'password' => 'rahasia123', 'role' => 'admin'], $admin)->assertCreated();
        $teacher = User::where('email', 'api@langkoh.test')->firstOrFail();
        $this->assertSame('guru', $teacher->role);
        $this->putJson("/api/guru/{$teacher->id}", ['name' => 'Guru Baru', 'email' => 'api@langkoh.test'], $admin)->assertOk();
        $this->deleteJson("/api/guru/{$teacher->id}", [], $admin)->assertOk();

        $this->postJson('/api/siswa', ['nis' => '9001', 'name' => 'Siswa Api', 'school_class_id' => SchoolClass::value('id'), 'is_active' => true], $admin)->assertCreated();
        $student = Student::where('nis', '9001')->firstOrFail();
        $this->postJson('/api/absensi', ['student_id' => $student->id, 'date' => '2026-12-14', 'status' => 'sakit'], $admin)->assertOk();
        $this->getJson('/api/absensi', $admin)->assertJsonFragment(['nis' => '9001', 'status' => 'sakit']);
    }
}
