<?php

namespace Tests\Feature;

use App\Models\Presensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FingerprintSimulationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_fingerprint_simulation_page_is_accessible()
    {
        $response = $this->get('/lfingerprint');
        $response->assertStatus(200);
        $response->assertSee('Tirtafield BioTerminal');
        $response->assertSee('3D LIVE SIMULATOR');
        $response->assertSee('TF-800');
    }

    public function test_fingerprint_punch_records_attendance_successfully()
    {
        $user = User::where('role', 'karyawan')->first() ?: User::first();

        $response = $this->postJson('/lfingerprint/punch', [
            'nik'             => $user->nik,
            'slot_type'       => 'masuk',
            'biometric_score' => 99.4,
            'is_dry_run'      => false,
            'device_sn'       => 'TF-800-KPR01',
            'device_name'     => 'TF-800 Biometric Terminal',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('status', 'VERIFIED');
        $response->assertJsonPath('data.user.nik', $user->nik);
        $response->assertJsonPath('data.punch.slot_type', 'masuk');
        $response->assertJsonPath('data.punch.approval_status', 'approved');

        // Verifikasi tersimpan di database presensi
        $this->assertDatabaseHas('presensi', [
            'nik'             => $user->nik,
            'slot_type'       => 'masuk',
            'approval_status' => 'approved',
            'tipe_pengajuan'  => 'dalamRadius',
        ]);
    }

    public function test_fingerprint_punch_rejects_low_biometric_score()
    {
        $user = User::first();

        $response = $this->postJson('/lfingerprint/punch', [
            'nik'             => $user->nik,
            'slot_type'       => 'masuk',
            'biometric_score' => 45.0, // Di bawah batas 60%
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('success', false);
        $response->assertJsonPath('status', 'REJECTED');
    }

    public function test_fingerprint_punch_rejects_unknown_user()
    {
        $response = $this->postJson('/lfingerprint/punch', [
            'nik'             => 'UNKNOWN_NIK_9999',
            'slot_type'       => 'masuk',
            'biometric_score' => 98.0,
        ]);

        $response->assertStatus(404);
        $response->assertJsonPath('success', false);
        $response->assertJsonPath('status', 'NOT_FOUND');
    }

    public function test_fingerprint_punch_with_pin_succeeds()
    {
        $user = User::whereNotNull('pin')->first() ?: User::first();
        if (!$user->pin) {
            $user->pin = '123456';
            $user->save();
        }

        $response = $this->postJson('/lfingerprint/punch', [
            'nik'         => $user->nik,
            'pin'         => $user->pin,
            'verify_mode' => 'PIN',
            'slot_type'   => 'masuk',
            'device_sn'   => 'X105-KPR01',
            'device_name' => 'Solution X105',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('status', 'VERIFIED');
        $response->assertJsonPath('data.verify_mode', 'PIN');
        $response->assertJsonPath('data.user.nik', $user->nik);

        $this->assertDatabaseHas('presensi', [
            'nik'             => $user->nik,
            'slot_type'       => 'masuk',
            'approval_status' => 'approved',
        ]);
    }

    public function test_fingerprint_punch_with_invalid_pin_is_rejected()
    {
        $user = User::first();

        $response = $this->postJson('/lfingerprint/punch', [
            'nik'         => $user->nik,
            'pin'         => 'WRONG_PIN_999999',
            'verify_mode' => 'PIN',
            'slot_type'   => 'masuk',
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('success', false);
        $response->assertJsonPath('status', 'REJECTED');
        $response->assertJsonPath('data.reason', 'PIN_MISMATCH');
    }

    public function test_fingerprint_logs_returns_json_data()
    {
        $response = $this->getJson('/lfingerprint/logs');
        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $this->assertIsArray($response->json('data'));
    }

    public function test_adms_handshake_returns_protocol_response()
    {
        $response = $this->get('/iclock/cdata?SN=TF-800-KPR01');
        $response->assertStatus(200);
        $response->assertSee('GET OPTION FROM: TF-800-KPR01');
    }

    public function test_adms_post_records_attendance_successfully()
    {
        $user = User::first();
        $today = now()->format('Y-m-d H:i:s');
        $payload = "{$user->nik}\t{$today}\t0\t1\t99.4\t0";

        $response = $this->call('POST', '/iclock/cdata?SN=TF-800-KPR01', [], [], [], [
            'CONTENT_TYPE' => 'text/plain',
        ], $payload);

        $response->assertStatus(200);
        $response->assertSee('OK: 1');

        $this->assertDatabaseHas('presensi', [
            'nik'             => $user->nik,
            'slot_type'       => 'masuk',
            'approval_status' => 'approved',
        ]);
    }
}
