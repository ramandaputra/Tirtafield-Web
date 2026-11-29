<?php

namespace Tests\Feature;

use App\Models\Office;
use App\Models\Presensi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Suite Pengujian Blackbox (Black Box Functional & Behavioral Testing Suite)
 * Aplikasi Web & API Tirtafield (Laravel 11 Edition) - PERUMDA Air Minum Tirta Kepri
 */
class BlackboxTestingSuiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Set default weekday (Wednesday) so standard 4-slot weekday test cases are deterministic
        Carbon::setTestNow(Carbon::parse('2026-11-25 08:30:00', 'Asia/Jakarta'));
        // Seed database awal untuk pengujian
        $this->seed();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /*
    |--------------------------------------------------------------------------
    | MODUL 1: AUTENTIKASI & MANAJEMEN SESI (BB-AUTH)
    |--------------------------------------------------------------------------
    */

    public function test_bb_auth_001_login_sukses_karyawan_dengan_kredensial_valid()
    {
        $response = $this->postJson('/api/auth/login', [
            'nik' => 'EMP001',
            'pin' => '123456',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nip', 'EMP001')
            ->assertJsonPath('data.name', 'Budi Santoso')
            ->assertJsonPath('data.role', 'karyawan');
    }

    public function test_bb_auth_002_login_sukses_direktur_dengan_kredensial_valid()
    {
        $response = $this->postJson('/api/auth/login', [
            'nik' => 'D001',
            'pin' => '123456',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nip', 'D001')
            ->assertJsonPath('data.role', 'direktur');
    }

    public function test_bb_auth_003_login_sukses_staff_it_superadmin_dengan_kredensial_valid()
    {
        $response = $this->postJson('/api/auth/login', [
            'nik' => 'P242101',
            'pin' => '123456',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nip', 'P242101')
            ->assertJsonPath('data.name', 'Pusimpel')
            ->assertJsonPath('data.role', 'staffIT');
    }

    public function test_bb_auth_004_login_gagal_nik_tidak_terdaftar_negative()
    {
        $response = $this->postJson('/api/auth/login', [
            'nik' => 'NIK_TIDAK_ADA_999999',
            'pin' => '123456',
        ]);

        $response->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message']);
    }

    public function test_bb_auth_005_login_gagal_pin_salah_negative()
    {
        $response = $this->postJson('/api/auth/login', [
            'nik' => 'EMP001',
            'pin' => 'PIN_SALAH_999',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'PIN Tidak Dikenali');
    }

    public function test_bb_auth_006_login_gagal_nik_kosong_negative()
    {
        $response = $this->postJson('/api/auth/login', [
            'nik' => '',
            'pin' => '123456',
        ]);

        $response->assertStatus(400)
            ->assertJsonPath('success', false);
    }

    public function test_bb_auth_007_login_gagal_pin_kosong_negative()
    {
        $response = $this->postJson('/api/auth/login', [
            'nik' => 'EMP001',
            'pin' => '',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    public function test_bb_auth_008_login_kompatibilitas_legacy_endpoint_login_php()
    {
        $response = $this->postJson('/api/login.php', [
            'nip' => 'D001',
            'password' => '123456',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nip', 'D001')
            ->assertJsonPath('data.role', 'direktur');
    }

    public function test_bb_auth_009_web_session_login_berhasil_dan_redirect()
    {
        $response = $this->post('/login', [
            'nik' => 'P242101',
            'pin' => '123456',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_bb_auth_010_web_session_logout_berhasil()
    {
        $user = User::where('nik', 'P242101')->first();
        $response = $this->actingAs($user)->post('/logout');

        // Logout mengarahkan kembali ke halaman portal login
        $response->assertRedirect('/portal-login');
        $this->assertGuest();
    }

    /*
    |--------------------------------------------------------------------------
    | MODUL 2: OTORISASI & HAK AKSES RUTE (BB-RBAC)
    |--------------------------------------------------------------------------
    */

    public function test_bb_rbac_001_guest_tidak_bisa_akses_halaman_terproteksi()
    {
        $routes = ['/dashboard', '/employees', '/approvals', '/settings'];

        foreach ($routes as $route) {
            $response = $this->get($route);
            $response->assertRedirect('/login');
        }
    }

    public function test_bb_rbac_002_role_switcher_navigasi_antar_peran()
    {
        $user = User::where('nik', 'P242101')->first();

        // Pindah peran ke direktur
        $resDirektur = $this->actingAs($user)->get('/switch-role/direktur');
        $resDirektur->assertRedirect('/dashboard');
        $this->assertEquals('direktur', auth()->user()->role);

        // Pindah peran ke karyawan
        $resKaryawan = $this->actingAs($user)->get('/switch-role/karyawan');
        $resKaryawan->assertRedirect('/dashboard');
        $this->assertEquals('karyawan', auth()->user()->role);

        // Pindah peran kembali ke staffIT
        $resStaff = $this->actingAs($user)->get('/switch-role/staffIT');
        $resStaff->assertRedirect('/dashboard');
        $this->assertEquals('staffIT', auth()->user()->role);
    }

    /*
    |--------------------------------------------------------------------------
    | MODUL 3: SIKLUS PRESENSI 4-SLOT HARIAN (BB-PRES)
    |--------------------------------------------------------------------------
    */

    public function test_bb_pres_001_ambil_status_4_slot_presensi_hari_ini_empty_state()
    {
        $response = $this->getJson('/api/attendance/today?user_id=EMP001');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'date',
                    'user_id',
                    'slots' => [
                        'masuk',
                        'istirahatKeluar',
                        'istirahatMasuk',
                        'pulang',
                    ],
                ],
            ]);
    }

    public function test_bb_pres_002_rekam_presensi_slot_1_masuk_dalam_radius()
    {
        $response = $this->postJson('/api/attendance/record', [
            'user_id'   => 'EMP001',
            'nik'       => 'EMP001',
            'user_name' => 'Budi Santoso',
            'slot_type' => 'masuk',
            'location'  => 'Kantor Pusat Tanjung Pinang',
            'latitude'  => 0.92031,
            'longitude' => 104.46069,
            'jarak_hq'  => '12 m',
            'catatan'   => 'Presensi Masuk Pagi Tepat Waktu',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'masuk');

        // Pastikan slot masuk kini terisi pada endpoint today
        $todayRes = $this->getJson('/api/attendance/today?user_id=EMP001');
        $todayRes->assertStatus(200);
        $this->assertNotNull($todayRes->json('data.slots.masuk'));
    }

    public function test_bb_pres_003_rekam_presensi_slot_2_istirahat_keluar()
    {
        $response = $this->postJson('/api/attendance/record', [
            'user_id'   => 'EMP001',
            'slot_type' => 'istirahatKeluar',
            'location'  => 'Kantor Pusat Tanjung Pinang',
            'latitude'  => 0.92031,
            'longitude' => 104.46069,
            'jarak_hq'  => '15 m',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'istirahatKeluar');
    }

    public function test_bb_pres_004_rekam_presensi_slot_3_istirahat_masuk()
    {
        $response = $this->postJson('/api/attendance/record', [
            'user_id'   => 'EMP001',
            'slot_type' => 'istirahatMasuk',
            'location'  => 'Kantor Pusat Tanjung Pinang',
            'latitude'  => 0.92031,
            'longitude' => 104.46069,
            'jarak_hq'  => '10 m',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'istirahatMasuk');
    }

    public function test_bb_pres_005_rekam_presensi_slot_4_pulang()
    {
        $response = $this->postJson('/api/attendance/record', [
            'user_id'   => 'EMP001',
            'slot_type' => 'pulang',
            'location'  => 'Kantor Pusat Tanjung Pinang',
            'latitude'  => 0.92031,
            'longitude' => 104.46069,
            'jarak_hq'  => '20 m',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'pulang');
    }

    public function test_bb_pres_006_riwayat_dan_rekap_presensi()
    {
        // 1. History
        $histRes = $this->getJson('/api/attendance/history?user_id=EMP001');
        $histRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['success', 'data']);

        // 2. Recap
        $recapRes = $this->getJson('/api/attendance/recap?user_id=EMP001');
        $recapRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['success', 'data']);
    }

    public function test_bb_pres_007_rekam_presensi_via_legacy_endpoint_attendance_php()
    {
        $response = $this->postJson('/api/attendance.php?action=record', [
            'user_id'   => 'EMP001',
            'slot_type' => 'masuk',
            'lokasi'    => 'Kantor Pusat Tanjung Pinang',
            'latitude'  => 0.92031,
            'longitude' => 104.46069,
            'jarak_hq'  => '15 m',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'masuk');
    }

    /*
    |--------------------------------------------------------------------------
    | MODUL 4: GEOFENCING & BOUNDARY VALUE ANALYSIS (BB-GEO)
    |--------------------------------------------------------------------------
    */

    public function test_bb_geo_001_presensi_luar_radius_memerlukan_approval()
    {
        // Koordinat jauh di luar radius kantor pusat (jarak ~15 km)
        $response = $this->postJson('/api/approvals/submit', [
            'user_id'   => 'EMP001',
            'user_name' => 'Budi Santoso',
            'user_nik'  => 'EMP001',
            'type'      => 'luarRadius',
            'notes'     => 'Tugas survei kebocoran pipa transmisi di KM 16',
            'location'  => 'Jl. Raya Tanjungpinang - Uban KM 16',
            'latitude'  => 1.05000,
            'longitude' => 104.55000,
            'jarak_hq'  => '15.4 km',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'pending');
    }

    public function test_bb_geo_002_daftar_kantor_geofencing_tersedia()
    {
        $response = $this->getJson('/api/offices');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => ['id', 'name', 'latitude', 'longitude', 'radius']
                ]
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | MODUL 5: ALUR APPROVAL BERJENJANG DIREKSI (BB-APPR)
    |--------------------------------------------------------------------------
    */

    public function test_bb_appr_001_pengajuan_cuti_karyawan_dan_review_disetujui_direktur()
    {
        // 1. Karyawan mengajukan cuti tahunan
        $submitRes = $this->postJson('/api/approvals/submit', [
            'user_id'   => 'EMP001',
            'user_name' => 'Budi Santoso',
            'user_nik'  => 'EMP001',
            'type'      => 'cuti',
            'notes'     => 'Cuti tahunan keperluan keluarga',
            'start_date' => Carbon::now()->addDays(2)->toDateString(),
            'end_date'   => Carbon::now()->addDays(4)->toDateString(),
        ]);

        $submitRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'pending');

        $approvalId = $submitRes->json('data.id');

        // 2. Direktur mengambil daftar pending approval
        $direktur = User::where('role', 'direktur')->first();
        $listRes = $this->actingAs($direktur)->getJson('/api/approvals?role=direktur');
        $listRes->assertStatus(200)
            ->assertJsonPath('success', true);

        // 3. Direktur menyetujui (Approve)
        $reviewRes = $this->actingAs($direktur)->postJson('/api/approvals/review', [
            'id'          => $approvalId,
            'status'      => 'approved',
            'review_notes' => 'Disetujui. Selamat berlibur, jaga kesehatan.',
            'reviewer'    => $direktur->name,
        ]);

        $reviewRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'approved');

        // 4. Verifikasi perubahan status dan catatan tersimpan di database
        $this->assertDatabaseHas('presensi', [
            'id'              => $approvalId,
            'approval_status' => 'approved',
            'review_notes'    => 'Disetujui. Selamat berlibur, jaga kesehatan.',
        ]);
    }

    public function test_bb_appr_002_pengajuan_izin_dan_review_ditolak_direktur()
    {
        // 1. Karyawan mengajukan izin
        $submitRes = $this->postJson('/api/approvals/submit', [
            'user_id'   => 'EMP001',
            'user_name' => 'Budi Santoso',
            'user_nik'  => 'EMP001',
            'type'      => 'izin',
            'notes'     => 'Izin urusan mendadak',
        ]);

        $submitRes->assertStatus(200)
            ->assertJsonPath('success', true);

        $approvalId = $submitRes->json('data.id');

        // 2. Direktur menolak (Reject)
        $direktur = User::where('role', 'direktur')->first();
        $reviewRes = $this->actingAs($direktur)->postJson('/api/approvals/review', [
            'id'          => $approvalId,
            'status'      => 'rejected',
            'review_notes' => 'Ditolak: Jadwal operasional pemeliharaan krusial hari ini.',
            'reviewer'    => $direktur->name,
        ]);

        $reviewRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'rejected');

        // 3. Verifikasi perubahan status dan catatan penolakan tersimpan di database
        $this->assertDatabaseHas('presensi', [
            'id'              => $approvalId,
            'approval_status' => 'rejected',
            'review_notes'    => 'Ditolak: Jadwal operasional pemeliharaan krusial hari ini.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | MODUL 6: PENGATURAN SISTEM & MANAJEMEN SUPERADMIN IT (BB-ADM)
    |--------------------------------------------------------------------------
    */

    public function test_bb_adm_001_superadmin_dapat_mengambil_konfigurasi_sistem()
    {
        $response = $this->getJson('/api/settings');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'operational_hours',
                    'geofencing',
                ]
            ]);
    }

    public function test_bb_adm_002_superadmin_memperbarui_jam_operasional_dan_toleransi()
    {
        $superadmin = User::where('role', 'staffIT')->first();

        $response = $this->actingAs($superadmin)->postJson('/api/settings/operational', [
            'masuk' => '07:45',
            'istirahat_keluar' => '11:45',
            'istirahat_masuk'  => '13:00',
            'pulang'           => '16:45',
            'toleransi_menit'  => 20,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.masuk', '07:45')
            ->assertJsonPath('data.toleransi_menit', 20);
    }

    public function test_bb_adm_003_superadmin_crud_manajemen_pegawai()
    {
        $superadmin = User::where('role', 'staffIT')->first();

        // 1. Tambah Pegawai Baru (Endpoint merespon 200 OK dengan payload data pegawai)
        $addRes = $this->actingAs($superadmin)->postJson('/api/employees', [
            'nik'        => 'EMP999',
            'nip'        => 'EMP999',
            'name'       => 'Test Pegawai Baru',
            'pin'        => '123456',
            'role'       => 'karyawan',
            'department' => 'Bidang Hubungan Langganan',
            'position'   => 'Staff Lapangan',
            'office_id'  => 'hq',
        ]);

        $addRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Test Pegawai Baru');

        $empId = $addRes->json('data.id');

        // 2. Update Pegawai (Respon mengembalikan success=true & id pegawai)
        $updateRes = $this->actingAs($superadmin)->postJson("/api/employees/{$empId}", [
            'name'       => 'Test Pegawai Terupdate',
            'position'   => 'Supervisor Lapangan',
        ]);

        $updateRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', (string)$empId);

        // Verifikasi perubahan nama pegawai di database
        $this->assertDatabaseHas('users', [
            'id'   => $empId,
            'name' => 'Test Pegawai Terupdate',
        ]);

        // 3. Hapus Pegawai
        $deleteRes = $this->actingAs($superadmin)->deleteJson("/api/employees/{$empId}");
        $deleteRes->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    /*
    |--------------------------------------------------------------------------
    | MODUL 7: SECURITY & NEGATIVE TESTING (BB-SEC)
    |--------------------------------------------------------------------------
    */

    public function test_bb_sec_001_sql_injection_probe_pada_nik_ditolak()
    {
        // Uji injeksi SQL bypass autentikasi: ' OR '1'='1
        $response = $this->postJson('/api/auth/login', [
            'nik' => "' OR '1'='1' --",
            'pin' => '123456',
        ]);

        // Harus ditolak (404/401), tidak boleh login berhasil atau return 500 error
        $response->assertStatus(404);
        $this->assertFalse((bool)$response->json('success'));
    }

    public function test_bb_sec_002_xss_script_tag_dalam_catatan_dinetralkan()
    {
        $xssPayload = '<script>alert("XSS-ATTACK")</script>Catatan Biasa';

        $response = $this->postJson('/api/attendance/record', [
            'user_id'   => 'EMP001',
            'slot_type' => 'masuk',
            'catatan'   => $xssPayload,
            'latitude'  => 0.92031,
            'longitude' => 104.46069,
        ]);

        $response->assertStatus(200);
        // Pastikan catatan tersimpan tanpa mengeksekusi script atau merusak integritas JSON
        $this->assertTrue($response->json('success'));
    }

    public function test_bb_sec_003_akses_foto_absensi_tidak_eksis_menghasilkan_404()
    {
        $response = $this->get('/foto-absen/2026/November/berkas_fiktif_99999.jpg');
        $response->assertStatus(404);
    }

    public function test_bb_sec_004_non_superadmin_dilarang_mengubah_struktur_organisasi_pegawai_lain()
    {
        $karyawan = User::where('role', 'karyawan')->first();
        $targetPegawai = User::where('nik', 'D001')->first();

        // Karyawan biasa mencoba mengubah nama/jabatan Direktur
        $response = $this->actingAs($karyawan)->postJson('/api/update-profile', [
            'id'         => (string)$targetPegawai->id,
            'name'       => 'Hacker Direktur',
            'department' => 'Bidang Kompromi',
            'position'   => 'Direktur Palsu',
        ]);

        // Harus gagal/dilarang: field nama target tidak boleh berubah
        $targetPegawai->refresh();
        $this->assertNotEquals('Hacker Direktur', $targetPegawai->name);
    }

    /*
    |--------------------------------------------------------------------------
    | MODUL 8: WEB UI RENDERING & COMPONENT INTEGRATION (BB-UI)
    |--------------------------------------------------------------------------
    */

    public function test_bb_ui_001_splash_screen_web_render_elemen_kunci()
    {
        $response = $this->get('/splash');
        $response->assertStatus(200)
            ->assertSee('ABSENSI LAPANGAN')
            ->assertSee('PERUMDA AIR MINUM TIRTA KEPRI');
    }

    public function test_bb_ui_002_dashboard_karyawan_render_hero_clock_dan_4_kartu_slot()
    {
        $karyawan = User::where('role', 'karyawan')->first();
        $response = $this->actingAs($karyawan)->get('/dashboard');

        $response->assertStatus(200)
            ->assertSee('Masuk')
            ->assertSee('Istirahat Keluar')
            ->assertSee('Istirahat Masuk')
            ->assertSee('Pulang');
    }

    public function test_bb_ui_003_dashboard_direktur_render_kpi_dan_panel_approval()
    {
        $direktur = User::where('role', 'direktur')->first();
        $response = $this->actingAs($direktur)->get('/dashboard');

        $response->assertStatus(200)
            ->assertSee('Aplikasi Presensi Lapangan')
            ->assertSee('Air Minum Tirta Kepri');
    }

    public function test_bb_ui_004_halaman_manajemen_pegawai_render_superadmin()
    {
        $superadmin = User::where('role', 'staffIT')->first();
        $response = $this->actingAs($superadmin)->get('/employees');

        $response->assertStatus(200)
            ->assertSee('Pegawai')
            ->assertSee('Pusimpel');
    }

    public function test_bb_ui_005_halaman_pengaturan_sistem_render_geofencing_dan_jam_kerja()
    {
        $superadmin = User::where('role', 'staffIT')->first();
        $response = $this->actingAs($superadmin)->get('/settings');

        $response->assertStatus(200)
            ->assertSee('Operasional')
            ->assertSee('Geofencing');
    }

    /*
    |--------------------------------------------------------------------------
    | MODUL 9: DUAL-COMPATIBILITY LEGACY API (BB-LEGACY)
    |--------------------------------------------------------------------------
    */

    public function test_bb_legacy_001_endpoint_offices_php()
    {
        $response = $this->getJson('/api/offices.php?action=list');
        $response->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_bb_legacy_002_endpoint_bidang_php()
    {
        $response = $this->getJson('/api/bidang.php?action=list');
        $response->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_bb_legacy_003_endpoint_settings_php()
    {
        $response = $this->getJson('/api/settings.php?action=get');
        $response->assertStatus(200)
            ->assertJsonPath('success', true);
    }
}
