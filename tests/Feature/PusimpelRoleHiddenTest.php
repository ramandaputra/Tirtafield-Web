<?php

namespace Tests\Feature;

use App\Models\Presensi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PusimpelRoleHiddenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Memverifikasi model User mengenali role pusimpel secara tepat
     */
    public function test_user_model_role_pusimpel_helper(): void
    {
        $user = User::where('nik', 'PMP001')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->isPusimpel());
        $this->assertFalse($user->isKaryawan());
        $this->assertFalse($user->isDirektur());
        $this->assertFalse($user->isStaffIT());
        $this->assertEquals('pusimpel', $user->role);
    }

    /**
     * Memverifikasi login web dan API untuk akun role Pusimpel
     */
    public function test_pusimpel_login_and_switch_role(): void
    {
        // 1. Login Web
        $loginRes = $this->post('/login', [
            'nik' => 'PMP001',
            'pin' => '123456',
        ]);
        $loginRes->assertRedirect(route('web.dashboard'));
        $this->assertAuthenticated();
        $this->assertEquals('PMP001', auth()->user()->nik);

        // 2. Login API
        $apiRes = $this->postJson('/api/auth/login', [
            'nik' => 'PMP001',
            'pin' => '123456',
        ]);
        $apiRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nip', 'PMP001')
            ->assertJsonPath('data.role', 'pusimpel');

        // 3. Switch Role ke Pusimpel
        $switchRes = $this->get('/switch-role/pusimpel');
        $switchRes->assertRedirect(route('web.dashboard'));
        $this->assertAuthenticated();
        $this->assertEquals('PMP001', auth()->user()->nik);
    }

    /**
     * Memverifikasi presensi role Pusimpel menggunakan PIN tanpa selfie & geolocation,
     * serta otomatis disetujui (approved)
     */
    public function test_pusimpel_attendance_with_pin_without_selfie_and_gps(): void
    {
        $pusimpel = User::where('nik', 'PMP001')->first();
        $this->assertNotNull($pusimpel);

        $res = $this->postJson('/api/attendance/record', [
            'user_id'     => 'PMP001',
            'nik'         => 'PMP001',
            'slot_type'   => 'masuk',
            'pin'         => '123456',
            'verify_mode' => 'PIN',
            'is_pusimpel' => true,
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true);

        // Pastikan tersimpan di database dengan status approved otomatis
        $presensi = Presensi::where('nik', 'PMP001')->where('slot_type', 'masuk')->first();
        $this->assertNotNull($presensi);
        $this->assertEquals('approved', $presensi->approval_status);
        $this->assertStringContainsString('Pusimpel', $presensi->reviewed_by);
    }

    /**
     * Memverifikasi absensi role Pusimpel gagal jika PIN salah
     */
    public function test_pusimpel_attendance_fails_with_wrong_pin(): void
    {
        $res = $this->postJson('/api/attendance/record', [
            'user_id'     => 'PMP001',
            'nik'         => 'PMP001',
            'slot_type'   => 'masuk',
            'pin'         => '999999',
            'verify_mode' => 'PIN',
            'is_pusimpel' => true,
        ]);

        $res->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'PIN Tidak Dikenali');
    }

    /**
     * Memverifikasi tampilan dashboard role Pusimpel sama seperti karyawan
     * dengan alur modal PIN dan tanpa keharusan foto selfie atau geolocation
     */
    public function test_pusimpel_dashboard_view_matches_karyawan_with_pin_flow(): void
    {
        $pusimpel = User::where('nik', 'PMP001')->first();
        $this->assertNotNull($pusimpel);

        $res = $this->actingAs($pusimpel)->get('/dashboard');
        $res->assertStatus(200);

        $content = $res->getContent();
        // Memastikan antarmuka beranda mobile aktif seperti karyawan
        $this->assertStringContainsString('ABSENSI PUSIMPEL', $content);
        $this->assertStringContainsString('isPusimpel: true', $content);
        // Memastikan dialog verifikasi PIN tersedia
        $this->assertStringContainsString('x-show="staffPinModal"', $content);
        $this->assertStringContainsString('Verifikasi PIN Pusimpel', $content);
        $this->assertStringContainsString('tanpa swafoto dan geolocation', $content);
        // Memastikan slip bukti menunjukkan otomatis disetujui tanpa perlu persetujuan admin/superadmin
        $this->assertStringContainsString('Otomatis Disetujui (Role Pusimpel tidak memerlukan persetujuan)', $content);
    }

    /**
     * Memverifikasi Admin (Direktur) dan Superadmin (Staff IT) TIDAK DAPAT melihat
     * user role Pusimpel di daftar pegawai / manajemen karyawan
     */
    public function test_admin_and_superadmin_cannot_see_pusimpel_in_employee_list(): void
    {
        $admin = User::where('role', 'direktur')->first();
        $superadmin = User::where('role', 'staffIT')->first();
        $this->assertNotNull($admin);
        $this->assertNotNull($superadmin);

        // 1. Di dashboard Admin
        $resAdminDash = $this->actingAs($admin)->get('/dashboard');
        $resAdminDash->assertStatus(200);
        $resAdminDash->assertDontSee('PMP001');
        $resAdminDash->assertDontSee('Petugas Pusimpel');

        // 2. Di dashboard Superadmin
        $resSuperDash = $this->actingAs($superadmin)->get('/dashboard');
        $resSuperDash->assertStatus(200);
        $resSuperDash->assertDontSee('PMP001');
        $resSuperDash->assertDontSee('Petugas Pusimpel');

        // 3. Di halaman manajemen pegawai (/employees) bagi Admin & Superadmin
        $resAdminEmp = $this->actingAs($admin)->get('/employees');
        $resAdminEmp->assertStatus(200);
        $resAdminEmp->assertDontSee('PMP001');
        $resAdminEmp->assertDontSee('Petugas Pusimpel');

        $resSuperEmp = $this->actingAs($superadmin)->get('/employees');
        $resSuperEmp->assertStatus(200);
        $resSuperEmp->assertDontSee('PMP001');
        $resSuperEmp->assertDontSee('Petugas Pusimpel');

        // 4. Di API list pegawai
        $apiEmp = $this->actingAs($superadmin)->getJson('/api/employees.php?action=list');
        $apiEmp->assertStatus(200);
        $employeesData = $apiEmp->json('data');
        $found = collect($employeesData)->firstWhere('nip', 'PMP001');
        $this->assertNull($found, 'User role Pusimpel tidak boleh muncul di daftar pegawai API.');
    }

    /**
     * Memverifikasi Admin dan Superadmin TIDAK DAPAT melihat presensi dan approval role Pusimpel
     */
    public function test_admin_and_superadmin_cannot_see_pusimpel_attendance_and_approvals(): void
    {
        $admin = User::where('role', 'direktur')->first();
        $superadmin = User::where('role', 'staffIT')->first();

        // Buat presensi untuk user Pusimpel
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        Presensi::create([
            'nik'             => 'PMP001',
            'pgw_id'          => 'PMP001',
            'pgw_nama'        => 'Petugas Pusimpel',
            'tanggal'         => $today,
            'slot_type'       => 'masuk',
            'waktu'           => Carbon::now('Asia/Jakarta')->toTimeString(),
            'lokasi'          => 'Pusimpel Mobile',
            'status'          => 'Tepat Waktu',
            'approval_status' => 'approved',
            'reviewed_by'     => 'Sistem (Otomatis - Pusimpel)',
            'reviewed_at'     => Carbon::now('Asia/Jakarta'),
        ]);

        // 1. Cek di Recent Attendances & Approvals Dashboard Admin
        $resAdmin = $this->actingAs($admin)->get('/dashboard');
        $resAdmin->assertStatus(200);
        $resAdmin->assertDontSee('Petugas Pusimpel');

        // 2. Cek di Recent Attendances & Approvals Dashboard Superadmin
        $resSuper = $this->actingAs($superadmin)->get('/dashboard');
        $resSuper->assertStatus(200);
        $resSuper->assertDontSee('Petugas Pusimpel');

        // 3. Cek di Halaman Approvals Web
        $resAdminApp = $this->actingAs($admin)->get('/approvals');
        $resAdminApp->assertStatus(200);
        $resAdminApp->assertDontSee('Petugas Pusimpel');

        $resSuperApp = $this->actingAs($superadmin)->get('/approvals');
        $resSuperApp->assertStatus(200);
        $resSuperApp->assertDontSee('Petugas Pusimpel');

        // 4. API History Presensi: Akses ke NIK PMP001 ditolak untuk Admin dan Superadmin
        $apiHistAdmin = $this->actingAs($admin)->getJson('/api/attendance/history?user_id=PMP001');
        $apiHistAdmin->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Role Pusimpel tidak dapat dilihat pada tampilan admin/superadmin.');

        $apiHistSuper = $this->actingAs($superadmin)->getJson('/api/attendance/history?user_id=PMP001');
        $apiHistSuper->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Role Pusimpel tidak dapat dilihat pada tampilan admin/superadmin.');

        // 5. API Approval List: presensi Pusimpel tidak termuat
        $apiAppList = $this->actingAs($superadmin)->getJson('/api/approvals');
        $apiAppList->assertStatus(200);
        $records = $apiAppList->json('data');
        $foundRecord = collect($records)->firstWhere('nik', 'PMP001');
        $this->assertNull($foundRecord, 'Presensi Pusimpel tidak boleh muncul di daftar approval admin/superadmin.');
    }

    /**
     * Memverifikasi pengguna role Pusimpel sendiri tetap dapat mengakses riwayat miliknya
     */
    public function test_pusimpel_user_can_view_own_history(): void
    {
        $pusimpel = User::where('nik', 'PMP001')->first();

        $today = Carbon::now('Asia/Jakarta')->toDateString();
        Presensi::create([
            'nik'             => 'PMP001',
            'pgw_id'          => 'PMP001',
            'pgw_nama'        => 'Petugas Pusimpel',
            'tanggal'         => $today,
            'slot_type'       => 'masuk',
            'waktu'           => '08:00:00',
            'lokasi'          => 'Kantor Pusat',
            'status'          => 'Tepat Waktu',
            'approval_status' => 'approved',
            'reviewed_by'     => 'Sistem (Otomatis - Pusimpel)',
            'reviewed_at'     => Carbon::now('Asia/Jakarta'),
        ]);

        $res = $this->actingAs($pusimpel)->getJson('/api/attendance/history?user_id=PMP001');
        $res->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertNotEmpty($res->json('data'));
    }

    /**
     * Memverifikasi role Pusimpel TIDAK DAPAT dibuat/ditetapkan lewat API/aplikasi
     * (hanya bisa ditetapkan lewat database / phpMyAdmin)
     */
    public function test_cannot_assign_pusimpel_role_via_employee_create_api(): void
    {
        $superadmin = User::where('role', 'staffIT')->first();
        $this->assertNotNull($superadmin);

        $res = $this->actingAs($superadmin)->postJson('/api/employees', [
            'nip'           => 'TESTPMP99',
            'name'          => 'Petugas Ilegal',
            'role'          => 'pusimpel',
            'is_superadmin' => true,
            'actor_role'    => 'staffIT',
        ]);

        $res->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Penetapan role Pusimpel hanya dapat dilakukan langsung melalui database (phpMyAdmin).');

        // Pastikan tidak tersimpan di database
        $this->assertDatabaseMissing('users', ['nik' => 'TESTPMP99']);
    }

    /**
     * Memverifikasi role Pusimpel TIDAK DAPAT ditetapkan saat update pegawai lewat API/aplikasi
     */
    public function test_cannot_assign_pusimpel_role_via_employee_update_api(): void
    {
        $superadmin = User::where('role', 'staffIT')->first();
        $karyawan = User::where('role', 'karyawan')->first();
        $this->assertNotNull($superadmin);
        $this->assertNotNull($karyawan);

        $res = $this->actingAs($superadmin)->putJson('/api/employees/' . $karyawan->id, [
            'id'            => $karyawan->id,
            'role'          => 'pusimpel',
            'is_superadmin' => true,
            'actor_role'    => 'staffIT',
        ]);

        $res->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Penetapan role Pusimpel hanya dapat dilakukan langsung melalui database (phpMyAdmin).');

        // Pastikan role karyawan tidak berubah di database
        $karyawan->refresh();
        $this->assertNotEquals('pusimpel', $karyawan->role);
    }

    /**
     * Memverifikasi pegawai ber-role Pusimpel tidak dapat diubah atau dinonaktifkan lewat API/aplikasi
     */
    public function test_cannot_modify_or_delete_pusimpel_employee_via_api(): void
    {
        $superadmin = User::where('role', 'staffIT')->first();
        $pusimpel = User::where('nik', 'PMP001')->first();
        $this->assertNotNull($superadmin);
        $this->assertNotNull($pusimpel);

        // 1. Coba update pegawai Pusimpel via API
        $resUpdate = $this->actingAs($superadmin)->putJson('/api/employees/' . $pusimpel->id, [
            'id'            => $pusimpel->id,
            'name'          => 'Nama Diubah',
            'is_superadmin' => true,
            'actor_role'    => 'staffIT',
        ]);
        $resUpdate->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Data pegawai tidak ditemukan.');

        // 2. Coba delete / nonaktifkan pegawai Pusimpel via API
        $resDelete = $this->actingAs($superadmin)->deleteJson('/api/employees/' . $pusimpel->id, [
            'is_superadmin' => true,
            'actor_role'    => 'staffIT',
        ]);
        $resDelete->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Data pegawai tidak ditemukan.');

        // Pastikan tetap aktif dan nama tidak berubah
        $pusimpel->refresh();
        $this->assertTrue($pusimpel->is_active);
        $this->assertEquals('Petugas Pusimpel', $pusimpel->name);
    }
}
