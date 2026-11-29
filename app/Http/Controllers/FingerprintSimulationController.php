<?php

namespace App\Http\Controllers;

use App\Models\Office;
use App\Models\Presensi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FingerprintSimulationController extends Controller
{
    /**
     * Tampilan Halaman Simulasi 3D Mesin Absensi Fingerprint
     */
    public function index(Request $request)
    {
        $users = User::where('is_active', true)
            ->select('id', 'nik', 'name', 'position', 'department', 'role', 'avatar_url', 'office_name')
            ->orderBy('name', 'asc')
            ->get();

        $primaryOffice = Office::where('is_primary', true)->first() 
            ?: Office::where('is_active', true)->first();

        $offices = Office::where('is_active', true)->get();

        // 10 Log Presensi Terkini
        $recentLogs = Presensi::orderBy('waktu', 'desc')
            ->take(15)
            ->get();

        // Rekap presensi hari ini
        $todayDate = Carbon::now('Asia/Jakarta')->toDateString();
        $todayCount = Presensi::whereDate('tanggal', $todayDate)->count();

        $deviceInfo = [
            'sn'          => 'TF-800-KPR01',
            'name'        => 'Tirtafield BioTerminal TF-800',
            'model'       => 'ZKTeco ADMS / BioFinger Pro 3D',
            'ip'          => '192.168.0.25',
            'mac'         => '00:1A:79:3F:82:11',
            'firmware'    => 'Ver 4.2.18-TF (Cloud Push Ready)',
            'algorithm'   => 'BioFinger VX 10.0',
            'users_count' => $users->count(),
            'cloud_status'=> 'ONLINE (Terhubung ke Pusimpel)',
            'endpoint'    => url('/api/fingerprint/punch'),
        ];

        return view('fingerprint.simulation', compact(
            'users',
            'primaryOffice',
            'offices',
            'recentLogs',
            'todayDate',
            'todayCount',
            'deviceInfo'
        ));
    }

    /**
     * API Handler Simulasi & Punch Mesin Fingerprint (Mencatat ke Database Presensi via Sidik Jari atau PIN)
     */
    public function punch(Request $request): JsonResponse
    {
        $nik = trim((string)($request->input('nik') ?? $request->input('user_pin') ?? $request->input('user_id') ?? ''));
        $slotTypeInput = trim((string)($request->input('slot_type') ?? 'auto'));
        $biometricScore = (float)($request->input('biometric_score') ?? 99.40);
        $deviceSn = $request->input('device_sn') ?? 'TF-800-KPR01';
        $deviceName = $request->input('device_name') ?? 'TF-800 Biometric Terminal';
        $isDryRun = filter_var($request->input('is_dry_run', false), FILTER_VALIDATE_BOOLEAN);
        $verifyMode = strtoupper(trim((string)($request->input('verify_mode') ?? 'FINGERPRINT')));
        $inputPin = trim((string)($request->input('pin') ?? $request->input('password') ?? ''));

        // Jika bukan mode PIN (yakni mode Sidik Jari), lakukan verifikasi skor biometrik
        if ($verifyMode !== 'PIN') {
            // Jika skor biometrik di bawah threshold (< 60) -> Gagal Verifikasi Sidik Jari
            if ($biometricScore < 60.0) {
                return response()->json([
                    'success' => false,
                    'status'  => 'REJECTED',
                    'message' => 'Verifikasi Gagal: Sidik jari tidak dikenali (Skor kecocokan: ' . number_format($biometricScore, 1) . '% di bawah batas minimum 60%). Silakan coba lagi atau gunakan verifikasi PIN pada mesin.',
                    'data'    => [
                        'device_sn'          => $deviceSn,
                        'timestamp'          => Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
                        'biometric_score'    => $biometricScore,
                        'user_pin'           => $nik,
                        'verify_mode'        => 'FINGERPRINT',
                        'reason'             => 'BIOMETRIC_MISMATCH',
                        'allow_pin_fallback' => true,
                    ]
                ], 422);
            }
        }

        // Validasi Karyawan: Mendukung pencarian via NIK persis, ID, atau bagian angka NIK (misal: '202609' -> 'K202609')
        $user = User::where('nik', $nik)
            ->orWhereRaw('LOWER(nik) = ?', [strtolower($nik)])
            ->orWhere('id', $nik)
            ->first();

        if (!$user && !empty($nik)) {
            $digitsOnly = preg_replace('/\D/', '', $nik);
            if (!empty($digitsOnly)) {
                $user = User::where('nik', 'LIKE', '%' . $digitsOnly)->first();
            }
        }

        // Jika mode PIN dan user belum ditemukan dari NIK, periksa apakah input cocok dengan PIN unik karyawan
        if (!$user && $verifyMode === 'PIN') {
            $checkPin = !empty($inputPin) ? $inputPin : $nik;
            if (!empty($checkPin)) {
                $candidate = User::where('pin', $checkPin)->orWhere('password', $checkPin)->first();
                if ($candidate) {
                    $user = $candidate;
                    if (empty($inputPin)) {
                        $inputPin = $checkPin;
                    }
                }
            }
        }

        // Jika inputPin masih kosong tapi $nik terisi nilai PIN
        if ($user && $verifyMode === 'PIN' && empty($inputPin)) {
            $inputPin = $nik;
        }

        $now = Carbon::now('Asia/Jakarta');
        $todayDate = $now->toDateString();
        $formattedTime = $now->format('Y-m-d H:i:s');
        $timeOnly = $now->format('H:i:s');

        if (!$user) {
            return response()->json([
                'success' => false,
                'status'  => 'NOT_FOUND',
                'message' => "Pengguna dengan NIK/PIN '{$nik}' tidak terdaftar dalam database Tirtafield.",
                'data'    => [
                    'device_sn'   => $deviceSn,
                    'timestamp'   => $formattedTime,
                    'user_pin'    => $nik,
                    'verify_mode' => $verifyMode,
                    'reason'      => 'USER_NOT_REGISTERED',
                ]
            ], 404);
        }

        // Jika Verifikasi Menggunakan PIN: Cocokkan dengan PIN Karyawan di Aplikasi
        if ($verifyMode === 'PIN') {
            if (empty($inputPin) || !$user->verifySecret($inputPin)) {
                return response()->json([
                    'success' => false,
                    'status'  => 'REJECTED',
                    'message' => "Verifikasi PIN Gagal: PIN yang dimasukkan tidak cocok dengan akun {$user->name}. Pastikan memasukkan PIN yang sama dengan aplikasi Tirtafield.",
                    'data'    => [
                        'device_sn'   => $deviceSn,
                        'timestamp'   => $formattedTime,
                        'user_pin'    => $user->nik,
                        'user_name'   => $user->name,
                        'verify_mode' => 'PIN',
                        'reason'      => 'PIN_MISMATCH',
                    ]
                ], 422);
            }
        }

        // Tentukan Slot Presensi jika 'auto'
        $slotType = $this->resolveSlotType($user, $slotTypeInput, $now);

        // Evaluasi Ketepatan Waktu (Tepat Waktu / Terlambat)
        $verifyLabel = ($verifyMode === 'PIN') ? 'PIN Keamanan' : 'Sidik Jari Biometrik';
        $eval = Presensi::evaluatePunctuality(
            $now,
            $slotType,
            "[Mesin Fingerprint {$deviceSn}] Verifikasi {$verifyLabel} pada {$deviceName}"
        );
        $statusPunctuality = $eval['label'];

        // Ambil Data Kantor
        $office = $user->office ?: Office::where('is_primary', true)->first() ?: Office::first();
        $officeName = $office?->nama_kantor ?? 'Kantor Pusat PERUMDA Tirta Kepri Tanjung Pinang';
        $officeAddress = $office?->alamat ?? 'Jl. M.T Haryono, Km.3, Tanjungpinang, Kepulauan Riau';
        $officeLat = (float)($office?->latitude ?? 0.92031);
        $officeLng = (float)($office?->longitude ?? 104.46069);

        $presensiRecord = null;
        $transactionId = 'TX-FP-' . strtoupper(Str::random(8));

        // Jika BUKAN Dry Run, Simpan Langsung ke Database Presensi Tirtafield
        if (!$isDryRun) {
            $notes = ($verifyMode === 'PIN')
                ? "[Mesin Fingerprint {$deviceSn}] Verifikasi PIN Valid pada {$deviceName}"
                : "[Mesin Fingerprint {$deviceSn}] Verifikasi Biometrik Valid ({$biometricScore}%) pada {$deviceName}";

            $presensiRecord = Presensi::updateOrCreate(
                [
                    'nik'       => $user->nik,
                    'tanggal'   => $todayDate,
                    'slot_type' => $slotType,
                ],
                [
                    'pgw_id'          => (string)$user->id,
                    'pgw_nama'        => $user->name,
                    'waktu'           => $formattedTime,
                    'lokasi'          => "Mesin Fingerprint {$deviceName} ({$officeName})",
                    'latitude'        => $officeLat,
                    'longitude'       => $officeLng,
                    'alamat'          => $officeAddress,
                    'jarak_hq'        => '0 m (Terminal Fisik)',
                    'foto_url'        => $user->avatar_url ?: asset('images/app.jpg'),
                    'biometric_score' => ($verifyMode === 'PIN') ? 100.0 : $biometricScore,
                    'catatan'         => $notes,
                    'status'          => $statusPunctuality,
                    'approval_status' => 'approved',
                    'tipe_pengajuan'  => 'dalamRadius',
                    'reviewed_by'     => "Mesin Fingerprint ({$verifyLabel})",
                    'reviewed_at'     => $now,
                    'review_notes'    => "Presensi tercatat dan terverifikasi secara fisik via mesin {$deviceName} ({$verifyLabel}) {$deviceSn} tanpa perlu persetujuan direktur.",
                ]
            );
        }

        // Slot Code untuk Protokol ADMS ZKTeco (0: Masuk, 1: Pulang, 2: Istirahat Keluar, 3: Istirahat Masuk)
        $stateCode = match ($slotType) {
            'masuk'           => 0,
            'pulang'          => 1,
            'istirahatKeluar' => 2,
            'istirahatMasuk'  => 3,
            default           => 0,
        };

        // Format Payload Simulasi Protokol Hardware (ADMS raw line & REST JSON)
        $verifyTypeCode = ($verifyMode === 'PIN') ? 0 : 1; // 0: PIN/Password, 1: Fingerprint
        $effectiveScore = ($verifyMode === 'PIN') ? 100.0 : $biometricScore;
        $admsRaw = "{$user->nik}\t{$formattedTime}\t{$stateCode}\t{$verifyTypeCode}\t{$effectiveScore}\t0";
        $httpJson = [
            'device_sn'       => $deviceSn,
            'user_pin'        => $user->nik,
            'user_name'       => $user->name,
            'verify_type'     => $verifyTypeCode,
            'verify_mode'     => $verifyMode,
            'verify_score'    => $effectiveScore,
            'attendance_slot' => $slotType,
            'timestamp'       => $formattedTime,
            'location'        => $officeName,
        ];

        return response()->json([
            'success' => true,
            'status'  => 'VERIFIED',
            'message' => "Verifikasi Berhasil! Presensi [{$slotType}] via {$verifyLabel} atas nama {$user->name} berhasil dicatat.",
            'data'    => [
                'transaction_id'    => $transactionId,
                'verify_mode'       => $verifyMode,
                'user' => [
                    'id'          => $user->id,
                    'nik'         => $user->nik,
                    'name'        => $user->name,
                    'position'    => $user->position,
                    'department'  => $user->department,
                    'avatar_url'  => $user->avatar_url,
                ],
                'punch' => [
                    'slot_type'       => $slotType,
                    'slot_label'      => $this->getSlotLabel($slotType),
                    'verify_mode'     => $verifyMode,
                    'timestamp'       => $formattedTime,
                    'date'            => $todayDate,
                    'time'            => $timeOnly,
                    'punctuality'     => $statusPunctuality,
                    'biometric_score' => $effectiveScore,
                    'approval_status' => 'approved',
                    'location'        => "Terminal {$deviceName} ({$officeName})",
                    'distance'        => '0 m (Terminal Fisik)',
                ],
                'device' => [
                    'sn'   => $deviceSn,
                    'name' => $deviceName,
                    'ip'   => $request->ip() ?: '192.168.0.25',
                ],
                'protocol_payload' => [
                    'adms_raw'   => $admsRaw,
                    'http_json'  => $httpJson,
                    'endpoint'   => url('/api/fingerprint/punch'),
                ],
                'is_dry_run'        => $isDryRun,
                'presensi_record_id'=> $presensiRecord?->id,
            ],
        ]);
    }

    /**
     * Dapatkan Log Presensi Terbaru (JSON) untuk update tabel real-time
     */
    public function logs(Request $request): JsonResponse
    {
        $limit = min((int)($request->query('limit', 15)), 50);

        $logs = Presensi::orderBy('waktu', 'desc')
            ->take($limit)
            ->get()
            ->map(function ($item) {
                return [
                    'id'              => $item->id,
                    'nik'             => $item->nik,
                    'pgw_nama'        => $item->pgw_nama,
                    'tanggal'         => $item->tanggal ? Carbon::parse($item->tanggal)->format('d/m/Y') : '',
                    'waktu'           => $item->waktu,
                    'jam'             => Carbon::parse($item->waktu)->format('H:i:s'),
                    'slot_type'       => $item->slot_type,
                    'slot_label'      => $this->getSlotLabel($item->slot_type),
                    'status'          => $item->status,
                    'approval_status' => $item->approval_status,
                    'biometric_score' => $item->biometric_score,
                    'catatan'         => $item->catatan,
                    'lokasi'          => $item->lokasi,
                    'is_fingerprint'  => str_contains((string)$item->catatan, 'Fingerprint') || str_contains((string)$item->lokasi, 'Fingerprint'),
                ];
            });

        return response()->json([
            'success' => true,
            'count'   => $logs->count(),
            'data'    => $logs,
        ]);
    }

    /**
     * Protokol ZKTeco ADMS Webhook Compatibility (Endpoint /iclock/cdata)
     */
    public function admsPush(Request $request)
    {
        $sn = $request->query('SN') ?? $request->input('SN') ?? 'UNKNOWN';
        $table = $request->query('table') ?? $request->input('table') ?? '';

        // Handshake GET request dari mesin ZKTeco
        if ($request->isMethod('GET')) {
            $stamp = Carbon::now('Asia/Jakarta')->timestamp;
            return response("GET OPTION FROM: {$sn}\nStamp={$stamp}\nOpStamp=0\nPhotoStamp=0\nErrorDelay=30\nDelay=10\nTransTimes=00:00;14:00\nTransInterval=1\nTransFlag=1111000000\nRealtime=1\nEncrypt=0\n", 200)
                ->header('Content-Type', 'text/plain');
        }

        // POST request pengiriman log absensi dari mesin
        if ($request->isMethod('POST')) {
            $content = $request->getContent();
            $lines = explode("\n", trim($content));
            $count = 0;

            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line)) continue;

                // Format ADMS: NIK \t TIMESTAMP \t STATE_CODE \t VERIFY_TYPE \t ...
                $parts = preg_split('/\t+|\s+/', $line);
                if (count($parts) >= 2) {
                    $nik = $parts[0];
                    $time = $parts[1] . (isset($parts[2]) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $parts[2]) ? ' ' . $parts[2] : '');
                    $state = isset($parts[3]) ? (int)$parts[3] : 0;

                    $slot = match ($state) {
                        0 => 'masuk',
                        1 => 'pulang',
                        2 => 'istirahatKeluar',
                        3 => 'istirahatMasuk',
                        default => 'masuk'
                    };

                    $user = User::where('nik', $nik)->first();
                    if ($user) {
                        $parsedTime = Carbon::parse($time, 'Asia/Jakarta');
                        $eval = Presensi::evaluatePunctuality($parsedTime, $slot, "[ZKTeco ADMS SN: {$sn}]");

                        Presensi::updateOrCreate(
                            [
                                'nik'       => $user->nik,
                                'tanggal'   => $parsedTime->toDateString(),
                                'slot_type' => $slot,
                            ],
                            [
                                'pgw_id'          => (string)$user->id,
                                'pgw_nup'         => $user->nik,
                                'pgw_nama'        => $user->name,
                                'waktu'           => $parsedTime->format('Y-m-d H:i:s'),
                                'lokasi'          => "Mesin Fingerprint ZKTeco SN: {$sn}",
                                'jarak_hq'        => '0 m (Terminal Fisik)',
                                'biometric_score' => 99.4,
                                'catatan'         => "[ZKTeco ADMS Mesin SN: {$sn}] Push Otomatis",
                                'status'          => $eval['label'],
                                'approval_status' => 'approved',
                                'tipe_pengajuan'  => 'dalamRadius',
                            ]
                        );
                        $count++;
                    }
                }
            }

            return response("OK: {$count}", 200)->header('Content-Type', 'text/plain');
        }

        return response('OK', 200);
    }

    /**
     * Resolusi cerdas jenis slot presensi berdasarkan waktu & riwayat hari ini
     */
    private function resolveSlotType(User $user, string $slotInput, Carbon $now): string
    {
        $normalized = strtolower(str_replace(['_', ' ', '-'], '', $slotInput));
        if (in_array($normalized, ['masuk', 'istirahatkeluar', 'istirahatmasuk', 'pulang'])) {
            return match ($normalized) {
                'masuk'           => 'masuk',
                'istirahatkeluar' => 'istirahatKeluar',
                'istirahatmasuk'  => 'istirahatMasuk',
                'pulang'          => 'pulang',
            };
        }

        // Jika 'auto', periksa slot hari ini untuk user bersangkutan
        $todayDate = $now->toDateString();
        $existing = Presensi::where('nik', $user->nik)
            ->whereDate('tanggal', $todayDate)
            ->pluck('slot_type')
            ->toArray();

        // Khusus hari Sabtu dan Minggu hanya ada 2 kali absensi: Masuk dan Pulang
        if ($now->dayOfWeekIso >= 6) {
            if (!in_array('masuk', $existing)) {
                return 'masuk';
            }
            if (!in_array('pulang', $existing)) {
                return 'pulang';
            }
            return 'pulang';
        }

        $hour = $now->hour;
        $minute = $now->minute;
        $decimalTime = $hour + ($minute / 60.0);

        if (!in_array('masuk', $existing) && $decimalTime < 11.5) {
            return 'masuk';
        }

        if (in_array('masuk', $existing) && !in_array('istirahatKeluar', $existing) && $decimalTime >= 11.0 && $decimalTime < 13.0) {
            return 'istirahatKeluar';
        }

        if (in_array('istirahatKeluar', $existing) && !in_array('istirahatMasuk', $existing) && $decimalTime >= 12.5 && $decimalTime < 15.0) {
            return 'istirahatMasuk';
        }

        if (in_array('masuk', $existing) && !in_array('pulang', $existing) && $decimalTime >= 15.0) {
            return 'pulang';
        }

        // Fallback default berdasarkan rentang jam
        if ($decimalTime < 11.5) return 'masuk';
        if ($decimalTime >= 11.5 && $decimalTime < 13.0) return 'istirahatKeluar';
        if ($decimalTime >= 13.0 && $decimalTime < 15.5) return 'istirahatMasuk';
        return 'pulang';
    }

    private function getSlotLabel(string $slotType): string
    {
        return match ($slotType) {
            'masuk'           => 'Absen Masuk',
            'istirahatKeluar' => 'Istirahat Keluar',
            'istirahatMasuk'  => 'Istirahat Masuk',
            'pulang'          => 'Absen Pulang',
            default           => ucfirst($slotType),
        };
    }
}
