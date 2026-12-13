<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\FaceDescriptor;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->travelTo('2026-12-14 06:30:00'); // Senin
    }

    private function user(string $role): User
    {
        return User::where('email', "$role@langkoh.test")->firstOrFail();
    }

    private function face(float $value): array
    {
        return array_fill(0, 128, $value);
    }

    private function enroll(Student $student, float $value)
    {
        return $this->actingAs($this->user('admin'))->postJson("/admin/siswa/{$student->id}/wajah", [
            'consent' => true,
            'samples' => [$this->face($value), $this->face($value), $this->face($value)],
        ]);
    }

    private function scan(float $value)
    {
        return $this->actingAs($this->user('kiosk'))->postJson('/kiosk/scan', ['descriptor' => $this->face($value)]);
    }

    public function test_login_checks_password_and_redirects_by_role(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->post('/login', ['email' => 'admin@langkoh.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => 'kiosk@langkoh.test', 'password' => 'password'])->assertRedirect('/kiosk');
        $this->get('/login')->assertRedirect('/kiosk');
    }

    public function test_roles_are_enforced(): void
    {
        $this->actingAs($this->user('kiosk'))->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($this->user('guru'))->get('/admin/siswa')->assertForbidden();
        $this->actingAs($this->user('guru'))->get('/kiosk')->assertForbidden();
    }

    public function test_every_page_renders(): void
    {
        Holiday::create(['date' => '2026-12-25', 'description' => 'Natal']);
        LeaveRequest::create(['student_id' => Student::first()->id, 'type' => 'izin', 'start_date' => '2026-12-14',
            'end_date' => '2026-12-14', 'reason' => 'Acara keluarga']);
        $id = Student::first()->id;

        $this->get('/login')->assertOk();
        $this->actingAs($this->user('admin'));

        foreach (['/', '/kiosk', '/admin/dashboard', '/admin/absensi', '/admin/izin', '/admin/siswa', '/admin/siswa/create',
            "/admin/siswa/$id/edit", "/admin/siswa/$id/wajah", '/admin/kelas', '/admin/akun', '/admin/pengaturan'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_enrollment_is_encrypted_and_rejects_duplicate_face(): void
    {
        [$first, $second] = Student::all();

        $this->enroll($first, 0.1)->assertOk();
        $this->assertNotNull($first->fresh()->consent_at);
        $this->assertStringNotContainsString('0.1', DB::table('face_descriptors')->value('descriptor'));
        $this->enroll($second, 0.1)->assertUnprocessable();
        $this->assertSame(3, FaceDescriptor::count());
        $this->get("/admin/siswa/{$first->id}/wajah")->assertOk()->assertSee('Data Wajah Tersimpan')->assertSee('128 angka');
    }

    public function test_enrollment_photos_are_private_and_removed_with_face_data(): void
    {
        Storage::fake('local');
        $student = Student::first();
        // JPEG 1x1 piksel
        $photo = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';
        $url = "/admin/siswa/{$student->id}/wajah";

        $this->actingAs($this->user('admin'))->postJson($url, [
            'consent' => true,
            'samples' => [$this->face(0.1), $this->face(0.1), $this->face(0.1)],
            'photos'  => [$photo, $photo, $photo],
        ])->assertOk();

        $this->assertCount(3, $student->photoPaths());
        $this->get($url)->assertSee('Lihat Foto Hasil Scan');
        $this->get("$url/foto/1")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs($this->user('guru'))->get("$url/foto/1")->assertForbidden();

        $this->actingAs($this->user('admin'))->delete($url);
        $this->assertSame([], $student->photoPaths());
    }

    public function test_radius_and_attendance_proof(): void
    {
        Storage::fake('local');
        $student = Student::first();
        $this->enroll($student, 0.1);
        AttendanceSetting::current()->update(['latitude' => -0.4600000, 'longitude' => 100.4000000, 'radius' => 100]);

        $photo = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';
        $scan = fn (array $extra) => $this->actingAs($this->user('kiosk'))
            ->postJson('/kiosk/scan', ['descriptor' => $this->face(0.1)] + $extra);

        $scan([])->assertUnprocessable();
        $scan(['latitude' => -0.47, 'longitude' => 100.4])->assertUnprocessable();
        $this->assertSame(0, Attendance::count());
        $scan(['latitude' => -0.4601, 'longitude' => 100.4, 'photo' => $photo])->assertOk();

        $attendance = Attendance::first();
        $this->actingAs($this->user('admin'))->get('/admin/absensi')->assertSee('Foto');
        $this->get("/admin/absensi/{$attendance->id}/bukti/in")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs($this->user('kiosk'))->get("/admin/absensi/{$attendance->id}/bukti/in")->assertForbidden();
    }

    public function test_check_in_then_check_out(): void
    {
        $student = Student::first();
        $this->enroll($student, 0.1);

        $this->scan(0.9)->assertNotFound();
        $this->scan(0.1)->assertOk()->assertJsonPath('name', $student->name);
        $this->scan(0.1)->assertOk()->assertJsonPath('message', 'Anda sudah absen.');

        $this->travelTo('2026-12-14 14:05:00');
        $this->scan(0.1)->assertOk();

        $this->assertDatabaseHas('attendances', ['student_id' => $student->id, 'status' => 'hadir',
            'check_in_at' => '06:30:00', 'check_out_at' => '14:05:00']);
    }

    public function test_late_and_non_school_day(): void
    {
        $this->enroll(Student::first(), 0.1);

        $this->travelTo('2026-12-14 07:15:00');
        $this->scan(0.1)->assertOk();
        $this->assertSame('terlambat', Attendance::first()->status);

        $this->travelTo('2026-12-13 06:30:00'); // Minggu
        $this->scan(0.1)->assertUnprocessable();
    }

    public function test_schedule_can_be_switched_off(): void
    {
        config(['attendance.schedule_enabled' => false]);
        $this->enroll(Student::first(), 0.1);
        $this->travelTo('2026-12-13 23:00:00'); // Minggu malam

        $url = $this->scan(0.1)->assertOk()->json('redirect');
        $this->get($url)->assertOk()->assertSee(Student::first()->name);
        $this->get('/kiosk/siswa/'.Student::first()->id)->assertForbidden();
        $this->scan(0.1)->assertOk();
        $this->assertDatabaseHas('attendances', ['status' => 'hadir', 'check_in_at' => '23:00:00', 'check_out_at' => '23:00:00']);

        $this->artisan('absensi:alpa')->assertSuccessful();
        $this->assertSame(1, Attendance::count());
    }

    public function test_approved_leave_and_absent_marker(): void
    {
        [$first, $second] = Student::all();
        $guru = $this->user('guru');

        $this->actingAs($guru)->post('/admin/izin', ['student_id' => $first->id, 'type' => 'sakit',
            'start_date' => '2026-12-14', 'end_date' => '2026-12-15', 'reason' => 'Demam'])->assertSessionHasNoErrors();
        $this->actingAs($guru)->patch('/admin/izin/'.LeaveRequest::first()->id, ['status' => 'disetujui']);

        $this->artisan('absensi:alpa')->assertSuccessful();

        $today = Attendance::where('date', '2026-12-14')->pluck('status', 'student_id');
        $this->assertSame('sakit', $today[$first->id]);
        $this->assertSame('alpa', $today[$second->id]);
        $this->assertSame(3, Attendance::count());
    }

    public function test_teacher_only_sees_own_class(): void
    {
        $other = SchoolClass::create(['name' => 'X IPA 2', 'grade' => 10]);
        $outsider = Student::create(['nis' => '2001', 'name' => 'Siswa Kelas Lain', 'school_class_id' => $other->id]);
        $this->actingAs($this->user('guru'));

        $this->get('/admin/absensi')->assertDontSee('Siswa Kelas Lain');
        $this->post('/admin/absensi', ['student_id' => $outsider->id, 'date' => '2026-12-14', 'status' => 'hadir'])->assertForbidden();
        $this->assertStringNotContainsString('Siswa Kelas Lain', $this->get('/admin/absensi/export')->streamedContent());
    }
}
