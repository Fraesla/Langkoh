<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\Message;
use App\Models\Payslip;
use App\Models\StaffAttendance;
use App\Models\StaffLeave;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolModulesTest extends TestCase
{
    use RefreshDatabase;

    private const PHOTO = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        Http::fake();
        $this->travelTo('2026-12-14 06:30:00'); // Senin
    }

    private function user(string $role): User
    {
        return User::where('email', "$role@langkoh.test")->firstOrFail();
    }

    private function as(string $role): static
    {
        return $this->actingAs($this->user($role));
    }

    private function presence(string $action)
    {
        return $this->as('guru')->postJson('/saya/presensi', ['action' => $action, 'photo' => self::PHOTO]);
    }

    public function test_new_pages_render_for_each_role(): void
    {
        $student = Student::first();
        $teacher = $this->user('guru');
        $pages = [
            'admin' => ['/admin/dashboard', '/admin/laporan/siswa', '/admin/presensi-guru', '/admin/gaji', '/admin/jadwal', '/admin/pesan',
                '/admin/siswa', '/admin/siswa/kartu', "/admin/siswa/{$student->id}/edit", '/admin/akun', "/admin/akun/{$teacher->id}/edit",
                '/admin/pengaturan', '/admin/absensi', '/kiosk'],
            'guru' => ['/admin/dashboard', '/admin/absensi', '/admin/izin', '/admin/laporan/siswa', '/saya/presensi', '/saya/izin', '/saya/slip'],
            'kepala' => ['/admin/dashboard', '/admin/absensi', '/admin/laporan/siswa', '/admin/presensi-guru', '/admin/gaji'],
        ];

        foreach ($pages as $role => $urls) {
            foreach ($urls as $url) {
                $this->as($role)->get($url)->assertOk();
            }
        }
    }

    public function test_new_pages_are_closed_to_other_roles(): void
    {
        $this->as('guru')->get('/admin/gaji')->assertForbidden();
        $this->as('guru')->get('/admin/presensi-guru')->assertForbidden();
        $this->as('kepala')->get('/admin/pesan')->assertForbidden();
        $this->as('kepala')->post('/admin/absensi', [])->assertForbidden();
        $this->as('admin')->post('/admin/gaji/sahkan')->assertForbidden();
        $this->as('kiosk')->get('/saya/presensi')->assertForbidden();
        $this->as('admin')->get('/saya/presensi')->assertForbidden(); // admin tidak ikut absensi
    }

    public function test_qr_card_records_attendance_and_logs_message(): void
    {
        $student = Student::first();
        $student->update(['parent_phone' => '081200000000']);

        $this->as('kiosk')->postJson('/kiosk/qr', ['token' => 'salah'])->assertNotFound();
        $this->postJson('/kiosk/qr', ['token' => $student->qr_token])->assertOk()->assertJsonPath('name', $student->name);

        $this->assertDatabaseHas('attendances', ['student_id' => $student->id, 'status' => 'hadir']);
        $message = Message::firstOrFail();
        $this->assertSame(['datang', 'simulasi', '081200000000'], [$message->type, $message->status, $message->phone]);
        Http::assertNothingSent(); // mode simulasi tidak boleh mengirim apa pun

        $old = $student->qr_token;
        $this->as('admin')->post("/admin/siswa/{$student->id}/qr-baru");
        $this->as('kiosk')->postJson('/kiosk/qr', ['token' => $old])->assertNotFound();
    }

    public function test_real_whatsapp_driver_reports_failure_and_can_resend(): void
    {
        config(['services.whatsapp.driver' => 'fonnte', 'services.whatsapp.token' => 'token-uji']);
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['api.fonnte.com/*' => Http::sequence()->push(['status' => false, 'reason' => 'invalid token'])->push(['status' => true])]);
        Student::query()->update(['parent_phone' => '081200000000']);

        $this->as('admin')->post('/admin/pesan/pengumuman', ['body' => 'Besok libur'])->assertSessionHasNoErrors();
        $message = Message::firstOrFail(); // dua siswa, satu nomor: satu pesan
        $this->assertSame(1, Message::count());
        $this->assertSame('gagal', $message->status);

        $message->update(['student_id' => null]);
        $this->post("/admin/pesan/{$message->id}/kirim-ulang");
        $this->assertSame('terkirim', $message->fresh()->status);
    }

    public function test_missing_students_are_notified_once(): void
    {
        $this->travelTo('2026-12-14 07:30:00');
        $this->artisan('absensi:belum-hadir')->assertSuccessful();
        $this->artisan('absensi:belum-hadir')->assertSuccessful();
        $this->assertSame(2, Message::where('type', 'belum_hadir')->count());
    }

    public function test_homeroom_teacher_records_from_phone(): void
    {
        $student = Student::first();
        $this->as('guru')->post("/admin/absensi/{$student->id}/catat")->assertSessionHas('success');
        $this->assertNotNull(Attendance::first()->check_in_at);
    }

    public function test_teacher_presence_measures_late_early_and_overtime(): void
    {
        $this->travelTo('2026-12-14 07:20:00');
        $this->presence('pulang')->assertUnprocessable();
        $this->presence('masuk')->assertOk();
        $this->presence('masuk')->assertUnprocessable();
        $this->travelTo('2026-12-14 15:30:00');
        $this->presence('pulang')->assertOk();

        $record = StaffAttendance::firstOrFail();
        $this->assertSame(['terlambat', 20, 0, 90], [$record->status, $record->late_minutes, $record->early_minutes, $record->overtime_minutes]);
        Storage::disk('local')->assertExists($record->proofPath('in'));
        $this->as('admin')->get("/admin/presensi-guru/{$record->id}/bukti/in")->assertOk();
    }

    public function test_teacher_shift_and_radius_apply(): void
    {
        $guru = $this->user('guru');
        $this->as('admin')->post('/admin/jadwal/shift', ['user_id' => $guru->id, 'day' => 1, 'start' => '06:00', 'end' => '12:00'])->assertSessionHasNoErrors();
        $this->presence('masuk')->assertOk();
        $this->assertSame(30, StaffAttendance::first()->late_minutes);

        AttendanceSetting::current()->update(['latitude' => -0.46, 'longitude' => 100.4, 'radius' => 100]);
        $this->presence('pulang')->assertUnprocessable();
    }

    public function test_correction_is_logged_and_leave_is_approved_by_headmaster(): void
    {
        $guru = $this->user('guru');
        $this->as('admin')->post('/admin/presensi-guru/koreksi', ['user_id' => $guru->id, 'date' => '2026-12-14', 'status' => 'hadir',
            'check_in_at' => '07:00', 'check_out_at' => '14:00', 'reason' => 'Lupa absen'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendance_changes', ['reason' => 'Lupa absen', 'changed_by' => $this->user('admin')->id]);

        $this->as('guru')->post('/saya/izin', ['type' => 'cuti', 'start_date' => '2026-12-15', 'end_date' => '2026-12-16', 'reason' => 'Keperluan']);
        $leave = StaffLeave::firstOrFail();
        $this->as('kepala')->patch("/admin/izin-pegawai/{$leave->id}", ['status' => 'disetujui'])->assertSessionHas('success');
        $this->assertSame(2, StaffAttendance::where('status', 'cuti')->count());
    }

    public function test_payroll_is_calculated_adjusted_approved_and_private(): void
    {
        $guru = $this->user('guru');
        $guru->update(['base_salary' => 2000000, 'allowance' => 300000]);
        AttendanceSetting::current()->update(['deduct_late' => 10000, 'deduct_absent' => 50000, 'overtime_rate' => 20000]);
        StaffAttendance::create(['user_id' => $guru->id, 'date' => '2026-12-01', 'status' => 'terlambat', 'late_minutes' => 15, 'overtime_minutes' => 90]);
        StaffAttendance::create(['user_id' => $guru->id, 'date' => '2026-12-02', 'status' => 'alpa']);

        $this->as('admin')->post('/admin/gaji/hitung', ['period' => '2026-12'])->assertSessionHasNoErrors();
        $slip = Payslip::where('user_id', $guru->id)->firstOrFail();
        $this->assertSame(2000000 + 300000 + 30000 - 60000, $slip->total());

        $this->as('guru')->get("/slip/{$slip->id}")->assertForbidden(); // masih draf
        $this->as('admin')->patch("/admin/gaji/{$slip->id}", ['adjustment' => 5000, 'note' => 'Transport']);
        $this->as('kepala')->post('/admin/gaji/sahkan', ['period' => '2026-12']);
        $this->as('guru')->get("/slip/{$slip->id}")->assertOk()->assertSee('2.275.000');
        $this->as('admin')->patch("/admin/gaji/{$slip->id}", ['adjustment' => 0])->assertUnprocessable();
    }

    public function test_csv_import_and_exports(): void
    {
        $class = Student::first()->schoolClass->name;
        $file = fn (string $text) => UploadedFile::fake()->createWithContent('data.csv', $text);

        $this->as('admin')->post('/admin/siswa/impor', ['file' => $file("nis;nama;kelas;hp_ortu\n3001;Siswa Impor;$class;0812\n3002;Salah Kelas;Tidak Ada;\n")])
            ->assertSessionHasErrors('file');
        $this->assertNull(Student::where('nis', '3001')->first());

        $this->post('/admin/siswa/impor', ['file' => $file("\xEF\xBB\xBFnis;nama;kelas;hp_ortu\n3001;Siswa Impor;$class;0812\n")])->assertSessionHasNoErrors();
        $this->assertSame('0812', Student::where('nis', '3001')->value('parent_phone'));

        $this->post('/admin/akun/impor', ['file' => $file("nama,email,password,jabatan,status,gaji_pokok,tunjangan\nGuru Baru,baru@langkoh.test,rahasia123,Guru,Tetap,1500000,0\n")])
            ->assertSessionHasNoErrors();
        $this->assertSame(1500000, (int) User::where('email', 'baru@langkoh.test')->value('base_salary'));

        foreach (['/admin/laporan/siswa/export', '/admin/presensi-guru/export', '/admin/gaji/export', '/admin/absensi/export'] as $url) {
            $this->get($url)->assertOk()->streamedContent();
        }
    }

    public function test_admin_manages_teacher_data(): void
    {
        $this->as('admin')->post('/admin/guru', ['name' => 'Guru Baru', 'email' => 'baru@langkoh.test', 'password' => 'rahasia123', 'role' => 'admin'])
            ->assertRedirect('/admin/guru');
        $teacher = User::where('email', 'baru@langkoh.test')->firstOrFail();
        $this->assertSame('guru', $teacher->role); // peran tidak bisa dinaikkan lewat form guru

        $this->get('/admin/guru?cari=Baru')->assertOk()->assertSee('Guru Baru');
        $this->get("/admin/guru/{$teacher->id}/edit")->assertOk();
        $this->put("/admin/guru/{$teacher->id}", ['name' => 'Guru Diubah', 'email' => 'baru@langkoh.test', 'position' => 'Guru Kelas'])
            ->assertRedirect('/admin/guru');
        $this->assertSame('Guru Diubah', $teacher->fresh()->name);

        $this->delete("/admin/guru/{$teacher->id}");
        $this->assertModelMissing($teacher);

        // Akun selain guru tidak bisa disentuh dari sini, dan guru tidak boleh membuka menunya
        $this->delete('/admin/guru/'.$this->user('kepala')->id)->assertNotFound();
        $this->as('guru')->get('/admin/guru')->assertForbidden();
    }

    public function test_only_teachers_see_own_attendance_menu(): void
    {
        $this->as('guru')->get('/admin/dashboard')->assertSee('Presensi Saya')->assertSee('Izin / Cuti Saya')->assertSee('Slip Gaji Saya');
        $this->as('admin')->get('/admin/dashboard')->assertDontSee('Presensi Saya')->assertDontSee('Izin / Cuti Saya')->assertDontSee('Slip Gaji Saya');
    }

    public function test_pwa_files_exist(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
        $this->assertFileExists(public_path('offline.html'));
        $this->get('/login')->assertSee('Download Aplikasi')->assertSee('manifest.webmanifest');
    }
}
