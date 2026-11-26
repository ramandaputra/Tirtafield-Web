<?php

namespace Tests\Feature;

use App\Models\Presensi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffPusimpelAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Memverifikasi model User mengenali role staffPusimpel secara akurat
     */
    public function test_user_model_role_helper_staff_pusimpel(): void
    {
        $user = User::where('nik', 'SP001')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->isStaffPusimpel());
        $this->assertFalse($user->isKaryawan());
        $this->assertFalse($user->isDirektur());
        $this->assertFalse($user->isStaffIT());
        $this->assertEquals('staffPusimpel', $user->role);
    }

    /**
     * Memverifikasi login API dan switch role untuk Staff Pusimpel
     */
    public function test_staff_pusimpel_login_and_switch_role(): void
    {
        // 1. Login API dengan NIK dan PIN
        $response = $this->postJson('/api/auth/login', [
            'nik' => 'SP001',
            'pin' => '123456',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nip', 'SP001')
            ->assertJsonPath('data.role', 'staffPusimpel');

        // 2. Switch role web
        $switchRes = $this->get('/switch-role/staffPusimpel');
        $switchRes->assertRedirect(route('web.dashboard'));
        $this->assertAuthenticated();
        $this->assertEquals('SP001', auth()->user()->nik);
    }

    /**
     * Memverifikasi absensi Staff Pusimpel ditolak jika PIN tidak diisi atau salah
     */
    public function test_staff_pusimpel_attendance_fails_without_pin_or_wrong_pin(): void
    {
        // 1. Tanpa PIN
        $resNoPin = $this->postJson('/api/attendance/record', [
            'user_id'   => 'SP001',
            'nik'       => 'SP001',
            'slot_type' => 'masuk',
        ]);

        $resNoPin->assertStatus(422)
            ->assertJsonPath('success', false);

        // 2. PIN Salah
        $resWrongPin = $this->postJson('/api/attendance/record', [
            'user_id'   => 'SP001',
            'nik'       => 'SP001',
            'slot_type' => 'masuk',
            'pin'       => '999999',
        ]);

        $resWrongPin->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'PIN Tidak Dikenali');
    }

    /**
     * Memverifikasi absensi Staff Pusimpel berhasil hanya dengan verifikasi PIN
     * tanpa memerlukan foto selfie dan tanpa geolocation/koordinat
     */
    public function test_staff_pusimpel_attendance_succeeds_with_pin_without_selfie_and_without_geolocation(): void
    {
        $res = $this->postJson('/api/attendance/record', [
            'user_id'           => 'SP001',
            'nik'               => 'SP001',
            'slot_type'         => 'masuk',
            'pin'               => '123456',
            'verify_mode'       => 'PIN',
            'is_staff_pusimpel' => true,
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'masuk')
            ->assertJsonPath('data.approval', 'approved');

        $this->assertEquals(100.0, (float)$res->json('data.biometric'));
        $this->assertStringContainsString('Staff Pusimpel', $res->json('data.notes'));

        // Pastikan presensi tersimpan di database dengan data terverifikasi
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $record = Presensi::where('nik', 'SP001')
            ->where('tanggal', $today)
            ->where('slot_type', 'masuk')
            ->first();

        $this->assertNotNull($record);
        $this->assertEquals('approved', $record->approval_status);
        $this->assertEquals('dalamRadius', $record->tipe_pengajuan);
        $this->assertNotEmpty($record->foto_url); // Avatar fallback
    }

    /**
     * Memverifikasi dashboard web dapat diakses oleh Staff Pusimpel
     */
    public function test_staff_pusimpel_dashboard_view(): void
    {
        $user = User::where('nik', 'SP001')->first();
        $this->actingAs($user);

        $res = $this->get('/dashboard');
        $res->assertStatus(200)
            ->assertSee('ABSENSI STAFF PUSIMPEL')
            ->assertSee('Verifikasi PIN Staff Pusimpel');
    }

    /**
     * Memverifikasi dashboard web Superadmin (staffIT) dapat diakses dan merender tampilan dengan baik
     */
    public function test_superadmin_dashboard_view_renders_successfully(): void
    {
        $user = User::where('role', 'staffIT')->first();
        $this->actingAs($user);

        $res = $this->get('/dashboard');
        $res->assertStatus(200)
            ->assertSee('Halo, ' . $user->name)
            ->assertSee('Superadmin IT')
            ->assertSee('Aplikasi Presensi Lapangan')
            ->assertSee('totalStaffPusimpel()');
    }

    /**
     * Memverifikasi Admin (direktur) dilarang melihat riwayat absensi Staff Pusimpel
     */
    public function test_admin_cannot_view_staff_pusimpel_history(): void
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        Presensi::create([
            'nik'             => 'SP001',
            'pgw_id'          => 'SP001',
            'pgw_nama'        => 'Staff Pusimpel',
            'tanggal'         => $today,
            'slot_type'       => 'masuk',
            'waktu'           => Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'status'          => 'Tepat Waktu',
            'approval_status' => 'approved',
            'reviewed_by'     => 'Sistem (Otomatis - Staff Pusimpel)',
            'reviewed_at'     => Carbon::now('Asia/Jakarta'),
        ]);

        $admin = User::where('role', 'direktur')->first();
        $this->actingAs($admin);

        // 1. Admin meminta riwayat spesifik user_id Staff Pusimpel -> Ditolak 403
        $res = $this->getJson('/api/attendance/history?user_id=SP001');
        $res->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Hanya superadmin yang dapat melihat riwayat absensi staff pusimpel, admin tidak memiliki hak akses.');

        // 2. Admin meminta riwayat umum tanpa user_id -> record Staff Pusimpel tidak boleh ada
        $resAll = $this->getJson('/api/attendance/history');
        $resAll->assertStatus(200);
        $niks = collect($resAll->json('data'))->pluck('nik')->all();
        $this->assertNotContains('SP001', $niks);

        // 3. Admin meminta permohonan/approval list dengan user_id Staff Pusimpel -> Ditolak 403
        $resApproval = $this->getJson('/api/approval/list?user_id=SP001&role=direktur');
        $resApproval->assertStatus(403);
    }

    /**
     * Memverifikasi Superadmin (staffIT) dapat melihat riwayat absensi Staff Pusimpel
     */
    public function test_superadmin_can_view_staff_pusimpel_history(): void
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        Presensi::create([
            'nik'             => 'SP001',
            'pgw_id'          => 'SP001',
            'pgw_nama'        => 'Staff Pusimpel',
            'tanggal'         => $today,
            'slot_type'       => 'masuk',
            'waktu'           => Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'status'          => 'Tepat Waktu',
            'approval_status' => 'approved',
            'reviewed_by'     => 'Sistem (Otomatis - Staff Pusimpel)',
            'reviewed_at'     => Carbon::now('Asia/Jakarta'),
        ]);

        $superadmin = User::where('role', 'staffIT')->first();
        $this->actingAs($superadmin);

        // 1. Superadmin meminta riwayat Staff Pusimpel -> Berhasil 200
        $res = $this->getJson('/api/attendance/history?user_id=SP001');
        $res->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertNotEmpty($res->json('data'));

        // 2. Superadmin melihat riwayat umum -> presensi Staff Pusimpel disertakan
        $resAll = $this->getJson('/api/attendance/history');
        $resAll->assertStatus(200);
        $niks = collect($resAll->json('data'))->pluck('nik')->all();
        $this->assertContains('SP001', $niks);
    }

    /**
     * Memverifikasi Staff Pusimpel dapat melihat riwayat absensinya sendiri
     */
    public function test_staff_pusimpel_can_view_own_history(): void
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        Presensi::create([
            'nik'             => 'SP001',
            'pgw_id'          => 'SP001',
            'pgw_nama'        => 'Staff Pusimpel',
            'tanggal'         => $today,
            'slot_type'       => 'masuk',
            'waktu'           => Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'status'          => 'Tepat Waktu',
            'approval_status' => 'approved',
        ]);

        $staffPusimpel = User::where('nik', 'SP001')->first();
        $this->actingAs($staffPusimpel);

        $res = $this->getJson('/api/attendance/history?user_id=SP001');
        $res->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertNotEmpty($res->json('data'));
    }

    /**
     * Memverifikasi Staff Pusimpel tidak memerlukan persetujuan dan Admin dilarang mereview
     */
    public function test_admin_cannot_review_staff_pusimpel_attendance(): void
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $presensi = Presensi::create([
            'nik'             => 'SP001',
            'pgw_id'          => 'SP001',
            'pgw_nama'        => 'Staff Pusimpel',
            'tanggal'         => $today,
            'slot_type'       => 'masuk',
            'waktu'           => Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'status'          => 'Tepat Waktu',
            'approval_status' => 'approved',
        ]);

        $admin = User::where('role', 'direktur')->first();
        $this->actingAs($admin);

        $res = $this->postJson('/api/approval/review', [
            'approval_id' => $presensi->id,
            'status'      => 'approved',
        ]);

        $res->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Presensi Staff Pusimpel otomatis disetujui dan tidak memerlukan persetujuan.');
    }

    /**
     * Memverifikasi Dashboard dan Approvals Admin mengecualikan data Staff Pusimpel
     */
    public function test_admin_dashboard_and_approvals_exclude_staff_pusimpel(): void
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        Presensi::create([
            'nik'             => 'SP001',
            'pgw_id'          => 'SP001',
            'pgw_nama'        => 'Staff Pusimpel',
            'tanggal'         => $today,
            'slot_type'       => 'masuk',
            'waktu'           => Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'status'          => 'Tepat Waktu',
            'approval_status' => 'approved',
            'reviewed_at'     => Carbon::now('Asia/Jakarta'),
        ]);

        $admin = User::where('role', 'direktur')->first();
        $this->actingAs($admin);

        $resDash = $this->get('/dashboard');
        $resDash->assertStatus(200);
        $recent = $resDash->viewData('recentAttendances');
        $this->assertFalse($recent->contains('nik', 'SP001'));

        $resApp = $this->get('/approvals');
        $resApp->assertStatus(200);
        $approvals = $resApp->viewData('approvals');
        $this->assertFalse(collect($approvals->items())->contains('nik', 'SP001'));
    }

    /**
     * Memverifikasi dropdown Bidang Pusimpel hanya memiliki opsi "Pusimpel" dan "Staff Pusimpel"
     */
    public function test_dropdown_bidang_pusimpel_only_pusimpel_and_staff_pusimpel(): void
    {
        $res = $this->getJson('/api/bidang');
        $res->assertStatus(200);

        $bidangPusimpel = collect($res->json('data'))->firstWhere('nama', 'Pusimpel');
        $this->assertNotNull($bidangPusimpel, 'Bidang Pusimpel harus ditemukan');

        $seksiList = collect($bidangPusimpel['seksi'])->pluck('nama')->all();
        $this->assertEquals(['Pusimpel', 'Staff Pusimpel'], $seksiList);
    }

    /**
     * Memverifikasi login web tidak mengalami CSRF token mismatch dan redirect sesuai role
     */
    public function test_web_login_submits_cleanly_for_all_roles(): void
    {
        $niks = ['SP001', 'P242101', 'D001', 'K202609'];

        foreach ($niks as $nik) {
            $user = User::where('nik', $nik)->first();
            $this->assertNotNull($user);

            $response = $this->post('/login', [
                'nik' => $user->nik,
                'pin' => $user->pin ?? '123456',
            ]);
            $response->assertStatus(302);
            $response->assertRedirect('/dashboard');
        }
    }

    /**
     * Memverifikasi dashboard merender tampilan lengkap tanpa blank screen untuk semua role
     */
    public function test_dashboard_renders_intact_for_all_roles(): void
    {
        $niks = ['SP001', 'P242101', 'D001', 'K202609'];

        foreach ($niks as $nik) {
            $user = User::where('nik', $nik)->first();
            $this->assertNotNull($user);

            $response = $this->actingAs($user)->get('/dashboard');
            $response->assertStatus(200);

            $content = $response->getContent();
            $this->assertStringNotContainsString('... [truncated', $content);
            $this->assertStringContainsString('tirtafieldApp()', $content);
            $this->assertGreaterThan(50000, strlen($content));
        }
    }

    /**
     * Memverifikasi pengguna/karyawan tidak diperbolehkan mengirim foto selfie dari galeri
     */
    public function test_karyawan_cannot_submit_selfie_from_gallery(): void
    {
        $karyawan = User::where('role', 'karyawan')->first();
        $this->assertNotNull($karyawan);

        // 1. Pengiriman dengan flag is_gallery = true
        $resGallery = $this->actingAs($karyawan)->postJson('/api/attendance/record', [
            'user_id'    => (string)$karyawan->id,
            'nik'        => $karyawan->nik,
            'slot_type'  => 'masuk',
            'is_gallery' => true,
            'foto_url'   => 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD...',
        ]);

        $resGallery->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Pengguna/karyawan tidak boleh mengirim foto selfie dari galeri. Wajib menggunakan kamera langsung.');

        // 2. Pengiriman dengan source = gallery
        $resSource = $this->actingAs($karyawan)->postJson('/api/attendance/record', [
            'user_id'      => (string)$karyawan->id,
            'nik'          => $karyawan->nik,
            'slot_type'    => 'masuk',
            'photo_source' => 'gallery',
            'foto_url'     => 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD...',
        ]);

        $resSource->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /**
     * Memverifikasi tampilan dashboard menonaktifkan opsi galeri dan mewajibkan kamera langsung
     */
    public function test_dashboard_view_disables_gallery_upload_for_attendance_selfie(): void
    {
        $karyawan = User::where('role', 'karyawan')->first();
        $this->assertNotNull($karyawan);

        $res = $this->actingAs($karyawan)->get('/dashboard');
        $res->assertStatus(200);

        $content = $res->getContent();
        // Memastikan input file selfie dan tombol galeri telah dihapus dari modal swafoto presensi
        $this->assertStringNotContainsString('id="selfieFileInput"', $content);
        $this->assertStringNotContainsString('Buka Kamera Ponsel / Galeri', $content);
        // Memastikan badge keamanan kamera langsung aktif
        $this->assertStringContainsString('Wajib Swafoto Kamera Langsung · Galeri Dinonaktifkan', $content);
    }

    /**
     * Memverifikasi Heads-Up Banner pengingat presensi hadir dan terkonfigurasi di dashboard karyawan
     */
    public function test_dashboard_heads_up_banner_component_is_present_and_configured(): void
    {
        $karyawan = User::where('role', 'karyawan')->first();
        $this->assertNotNull($karyawan);

        $res = $this->actingAs($karyawan)->get('/dashboard');
        $res->assertStatus(200);

        $content = $res->getContent();
        // Memastikan elemen Heads-Up Banner melayang di atas layar
        $this->assertStringContainsString('x-show="alarmBannerVisible"', $content);
        $this->assertStringContainsString('Pengingat Presensi Aktif', $content);
        $this->assertStringContainsString('Presensi Sekarang', $content);
        $this->assertStringContainsString('Tunda 5 Mnt', $content);
        $this->assertStringContainsString('openPresensiFromAlarm(alarmBannerData.slotType)', $content);
        $this->assertStringContainsString('dismissActiveAlarm(5)', $content);
    }

    /**
     * Memverifikasi logika pengecekan slot aktif dan pemicu heads-up banner otomatis terpasang
     */
    public function test_heads_up_banner_contains_active_slot_reminder_logic_and_snooze(): void
    {
        $karyawan = User::where('role', 'karyawan')->first();
        $this->assertNotNull($karyawan);

        $res = $this->actingAs($karyawan)->get('/dashboard');
        $res->assertStatus(200);

        $content = $res->getContent();
        // Memastikan Alpine state dan method reminder aktif
        $this->assertStringContainsString('checkActiveSlotReminder', $content);
        $this->assertStringContainsString('getCurrentActiveSlotForReminder', $content);
        $this->assertStringContainsString('alarmSnoozeUntil', $content);
        $this->assertStringContainsString('alarmSnoozeSlot', $content);
        $this->assertStringContainsString('checkScheduledAlarms', $content);
    }

    /**
     * Memverifikasi integrasi Heads-Up Banner untuk Staff Pusimpel terhubung ke verifikasi PIN
     */
    public function test_staff_pusimpel_dashboard_heads_up_banner_integrates_pin_verification(): void
    {
        $staffPusimpel = User::where('role', 'staffPusimpel')->first();
        $this->assertNotNull($staffPusimpel);

        $res = $this->actingAs($staffPusimpel)->get('/dashboard');
        $res->assertStatus(200);

        $content = $res->getContent();
        // Memastikan role Staff Pusimpel dikenali dan terhubung ke modal PIN
        $this->assertStringContainsString('isStaffPusimpel: true', $content);
        $this->assertStringContainsString('openStaffPinModal()', $content);
        $this->assertStringContainsString('x-show="alarmBannerVisible"', $content);
    }
}
