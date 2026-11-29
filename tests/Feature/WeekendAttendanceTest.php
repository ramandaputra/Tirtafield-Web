<?php

namespace Tests\Feature;

use App\Models\Presensi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeekendAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Memverifikasi endpoint /api/attendance/today hanya mengembalikan 2 slot (masuk & pulang) pada akhir pekan
     */
    public function test_weekend_today_endpoint_returns_only_2_slots(): void
    {
        // 2026-11-28 is a Saturday (ISO day 6)
        Carbon::setTestNow(Carbon::parse('2026-11-28 09:30:00', 'Asia/Jakarta'));

        $karyawan = User::where('role', 'karyawan')->first();
        $this->assertNotNull($karyawan);

        $res = $this->actingAs($karyawan)->getJson('/api/attendance/today?user_id=' . $karyawan->nik);
        $res->assertStatus(200)
            ->assertJsonPath('success', true);

        $slots = $res->json('data.slots');
        $this->assertArrayHasKey('masuk', $slots);
        $this->assertArrayHasKey('pulang', $slots);
        $this->assertArrayNotHasKey('istirahatKeluar', $slots);
        $this->assertArrayNotHasKey('istirahatMasuk', $slots);
    }

    /**
     * Memverifikasi presensi masuk dan pulang pada hari Sabtu/Minggu tidak ditentukan batas jam
     * dan selalu berstatus Tepat Waktu (tanpa keterlambatan)
     */
    public function test_weekend_record_masuk_and_pulang_flexible_and_always_on_time(): void
    {
        // 2026-11-28 is a Saturday (ISO day 6)
        // Presensi masuk dilakukan pukul 11:15 WIB (pada hari kerja normal sudah sangat terlambat)
        Carbon::setTestNow(Carbon::parse('2026-11-28 11:15:00', 'Asia/Jakarta'));

        $karyawan = User::where('role', 'karyawan')->first();
        $this->assertNotNull($karyawan);

        // 1. Presensi Masuk di hari Sabtu
        $resMasuk = $this->actingAs($karyawan)->postJson('/api/attendance/record', [
            'user_id'     => $karyawan->nik,
            'nik'         => $karyawan->nik,
            'slot_type'   => 'masuk',
            'latitude'    => 0.92031,
            'longitude'   => 104.46069,
            'foto'        => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
        ]);

        $resMasuk->assertStatus(200)
            ->assertJsonPath('success', true);

        $presensiMasuk = Presensi::where('nik', $karyawan->nik)
            ->whereDate('tanggal', '2026-11-28')
            ->where('slot_type', 'masuk')
            ->first();
        $this->assertNotNull($presensiMasuk);
        $this->assertEquals('Tepat Waktu', $presensiMasuk->status);

        // 2. Presensi Pulang di hari Sabtu pukul 13:45 WIB (pada hari kerja normal belum jam pulang)
        Carbon::setTestNow(Carbon::parse('2026-11-28 13:45:00', 'Asia/Jakarta'));

        $resPulang = $this->actingAs($karyawan)->postJson('/api/attendance/record', [
            'user_id'     => $karyawan->nik,
            'nik'         => $karyawan->nik,
            'slot_type'   => 'pulang',
            'latitude'    => 0.92031,
            'longitude'   => 104.46069,
            'foto'        => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
        ]);

        $resPulang->assertStatus(200)
            ->assertJsonPath('success', true);

        $presensiPulang = Presensi::where('nik', $karyawan->nik)
            ->whereDate('tanggal', '2026-11-28')
            ->where('slot_type', 'pulang')
            ->first();
        $this->assertNotNull($presensiPulang);
        $this->assertEquals('Tepat Waktu', $presensiPulang->status);
    }

    /**
     * Memverifikasi penolakan sesi istirahat pada hari Sabtu dan Minggu (hanya 2 kali absen)
     */
    public function test_weekend_rejects_istirahat_slots(): void
    {
        // 2026-11-29 is a Sunday (ISO day 7)
        Carbon::setTestNow(Carbon::parse('2026-11-29 12:00:00', 'Asia/Jakarta'));

        $karyawan = User::where('role', 'karyawan')->first();
        $this->assertNotNull($karyawan);

        // 1. Coba slot istirahatKeluar di hari Minggu
        $resKeluar = $this->actingAs($karyawan)->postJson('/api/attendance/record', [
            'user_id'   => $karyawan->nik,
            'nik'       => $karyawan->nik,
            'slot_type' => 'istirahatKeluar',
        ]);
        $resKeluar->assertStatus(400)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Khusus hari Sabtu dan Minggu hanya ada 2 kali absensi, yaitu Masuk dan Pulang.');

        // 2. Coba slot istirahatMasuk di hari Minggu
        $resMasuk = $this->actingAs($karyawan)->postJson('/api/attendance/record', [
            'user_id'   => $karyawan->nik,
            'nik'       => $karyawan->nik,
            'slot_type' => 'istirahatMasuk',
        ]);
        $resMasuk->assertStatus(400)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Khusus hari Sabtu dan Minggu hanya ada 2 kali absensi, yaitu Masuk dan Pulang.');
    }

    /**
     * Memverifikasi tampilan web dashboard pada hari Sabtu dan Minggu hanya menampilkan 2 sesi
     * dan menyembunyikan sesi istirahat keluar / masuk
     */
    public function test_weekend_web_dashboard_displays_2_sessions_and_hides_istirahat(): void
    {
        // 2026-11-28 is a Saturday (ISO day 6)
        Carbon::setTestNow(Carbon::parse('2026-11-28 08:30:00', 'Asia/Jakarta'));

        $karyawan = User::where('role', 'karyawan')->first();
        $this->assertNotNull($karyawan);

        $res = $this->actingAs($karyawan)->get('/dashboard');
        $res->assertStatus(200);

        $content = $res->getContent();
        // Memastikan header menampilkan 2 Sesi Presensi
        $this->assertStringContainsString('2 Sesi Presensi', $content);
        $this->assertStringContainsString('Presensi Masuk', $content);
        $this->assertStringContainsString('Presensi Pulang', $content);
        $this->assertStringContainsString('Lakukan Presensi Masuk', $content);

        // Memastikan kartu istirahat tidak ada di antarmuka presensi akhir pekan
        $this->assertStringNotContainsString('Lakukan Presensi Istirahat', $content);
        $this->assertStringNotContainsString('Lakukan Selesai Istirahat', $content);
        $this->assertStringNotContainsString('SESI SIANG', $content);
        $this->assertStringNotContainsString('SESI SIANG - KEMBALI BEKERJA', $content);
    }
}
