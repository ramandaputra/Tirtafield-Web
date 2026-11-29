<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Office;
use App\Models\Presensi;
use App\Models\User;
use App\Services\AttendancePhotoService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class AttendanceController extends Controller
{
    /**
     * Legacy Router untuk endpoint /api/attendance.php
     */
    public function legacyRouter(Request $request): JsonResponse
    {
        $action = $request->input('action') ?? $request->query('action') ?? 'today';

        return match ($action) {
            'today'   => $this->today($request),
            'record'  => $this->record($request),
            'history' => $this->history($request),
            'recap'   => $this->recap($request),
            default   => response()->json([
                'success' => false,
                'message' => 'Action tidak valid: ' . $action,
                'data'    => null,
            ], 400),
        };
    }

    /**
     * Dapatkan 4 slot presensi hari ini untuk user
     */
    public function today(Request $request): JsonResponse
    {
        $userId = trim($request->input('user_id') ?? $request->input('nik') ?? '');
        $userName = trim($request->input('user_name') ?? '');
        $todayDate = Carbon::now('Asia/Jakarta')->toDateString();

        if (empty($userId)) {
            return response()->json([
                'success' => false,
                'message' => 'user_id diperlukan',
                'data'    => null,
            ], 400);
        }

        $records = Presensi::where(function ($q) use ($userId) {
                $q->where('pgw_id', $userId)
                  ->orWhere('nik', $userId);
            })
            ->whereDate('tanggal', $todayDate)
            ->orderBy('waktu', 'asc')
            ->get();

        $nowJakarta = Carbon::now('Asia/Jakarta');
        $isWeekend = ($nowJakarta->dayOfWeekIso >= 6);

        $slots = $isWeekend ? [
            'masuk'  => null,
            'pulang' => null,
        ] : [
            'masuk'           => null,
            'istirahatKeluar' => null,
            'istirahatMasuk'  => null,
            'pulang'          => null,
        ];

        foreach ($records as $r) {
            $slotType = $r->slot_type;
            if (array_key_exists($slotType, $slots)) {
                $slots[$slotType] = $r->toSlotArray();
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Data presensi hari ini berhasil dimuat.',
            'data'    => [
                'date'      => $todayDate,
                'user_id'   => $userId,
                'user_name' => $userName,
                'slots'     => $slots,
            ],
        ], 200);
    }

    /**
     * Catat Presensi (Slot Masuk, Istirahat, Pulang)
     */
    public function record(Request $request): JsonResponse
    {
        $userId    = $request->input('user_id') ?? $request->input('pgw_id') ?? $request->input('nik') ?? auth()->id() ?? '';
        $userName  = $request->input('user_name') ?? $request->input('pgw_nama') ?? auth()->user()?->name ?? '';
        $userNik   = $request->input('nik') ?? $request->input('user_nip') ?? $request->input('user_nup') ?? auth()->user()?->nik ?? '';
        $slotType  = $request->input('slot_type') ?? 'masuk';
        $location  = $request->input('location') ?? $request->input('lokasi') ?? 'Kantor PERUMDA Tirta Kepri Tanjung Pinang';
        $latitude  = $request->filled('latitude') ? (float)$request->input('latitude') : 0.92031;
        $longitude = $request->filled('longitude') ? (float)$request->input('longitude') : 104.46069;
        $alamat    = $request->input('alamat') ?? 'Tj. Pinang Timur, Kota Tanjung Pinang, Kepulauan Riau';
        $jarakHq   = $request->input('jarak_hq') ?? '10 m';
        $fotoUrl   = $request->input('foto') ?? $request->input('foto_url') ?? $request->input('photo_url') ?? '';
        $notes     = $request->input('notes') ?? $request->input('catatan') ?? '';
        $lateReasonInput = trim((string)($request->input('late_reason') ?? $request->input('alasan_terlambat') ?? $request->input('alasan') ?? ''));
        if (!empty($lateReasonInput) && !str_contains($notes, '[TERLAMBAT')) {
            $notes = trim("[TERLAMBAT: {$lateReasonInput}] " . $notes);
        }

        if (empty($userId)) {
            return response()->json([
                'success' => false,
                'message' => 'user_id tidak boleh kosong',
                'data'    => null,
            ], 400);
        }

        $nowTime = Carbon::now('Asia/Jakarta');
        $isWeekend = ($nowTime->dayOfWeekIso >= 6);

        // Khusus hari Sabtu dan Minggu hanya ada 2 kali absensi: Masuk dan Pulang
        $normSlot = strtolower(str_replace(['_', ' ', '-'], '', $slotType));
        if ($isWeekend && in_array($normSlot, ['istirahatkeluar', 'istirahatmasuk'])) {
            return response()->json([
                'success' => false,
                'message' => 'Khusus hari Sabtu dan Minggu hanya ada 2 kali absensi, yaitu Masuk dan Pulang.',
                'data'    => null,
            ], 400);
        }

        // Sinkronkan data pengguna dari database
        $user = User::where('id', $userId)
            ->orWhere('nik', $userNik ?: $userId)
            ->first();

        if ($user) {
            $userId   = (string)$user->id;
            $userName = $userName ?: $user->name;
            $userNik  = $user->nik;
        } else {
            if (empty($userNik)) {
                $userNik = 'EMP-' . $userId;
            }
        }

        // Penanganan Khusus Role Staff Pusimpel & Pusimpel:
        // Tidak memerlukan foto selfie ataupun geolocation (GPS/koordinat).
        // Cukup memasukkan PIN verifikasi sebagai pengganti fingerprint langsung.
        $isPusimpelUser = ($user && $user->isPusimpel());
        $isStaffPusimpel = ($user && $user->isStaffPusimpel())
            || $isPusimpelUser
            || $request->input('verify_mode') === 'PIN'
            || $request->boolean('is_staff_pusimpel')
            || $request->boolean('is_pusimpel');

        if ($isStaffPusimpel) {
            $pin = trim((string)($request->input('pin') ?? $request->input('secret') ?? ''));
            if (empty($pin)) {
                return response()->json([
                    'success' => false,
                    'message' => 'PIN verifikasi presensi wajib dimasukkan.',
                    'errors'  => [
                        'pin' => ['PIN verifikasi presensi wajib dimasukkan.'],
                    ],
                ], 422);
            }

            if (!$user || !$user->verifySecret($pin)) {
                return response()->json([
                    'success' => false,
                    'message' => 'PIN Tidak Dikenali',
                    'errors'  => [
                        'pin' => ['PIN Tidak Dikenali'],
                    ],
                ], 422);
            }

            // Bypass foto selfie (gunakan avatar profil atau fallback asset sistem)
            if (empty($fotoUrl)) {
                $fotoUrl = $user->avatar_url ?: asset('images/app.jpg');
            }

            // Bypass geolocation & radius
            $latitude = 0.92031;
            $longitude = 104.46069;
            $isWithinRadius = true;
            $tipePengajuan = 'dalamRadius';
            $jarakHq = '0 m (Verifikasi PIN Staff Pusimpel)';
            if (empty($location) || $location === 'Kantor PERUMDA Tirta Kepri Tanjung Pinang') {
                $location = 'Kantor PERUMDA Tirta Kepri (Staff Pusimpel)';
            }

            if (!str_contains($notes, 'PIN Staff Pusimpel')) {
                $notes = trim('[Verifikasi PIN Staff Pusimpel (Pengganti Fingerprint)] ' . $notes);
            }
        } else {
            // Kebijakan Keamanan: Pengguna/karyawan tidak boleh mengirim foto selfie dari galeri ponsel
            $source = strtolower((string)($request->input('source') ?? $request->input('photo_source') ?? ''));
            $isGallery = $request->boolean('is_gallery')
                || $request->input('is_from_gallery') === true
                || $request->input('is_from_gallery') === 1
                || $request->input('is_from_gallery') === '1'
                || $source === 'gallery'
                || $source === 'galeri';

            if ($isGallery) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pengguna/karyawan tidak boleh mengirim foto selfie dari galeri. Wajib menggunakan kamera langsung.',
                    'errors'  => [
                        'foto' => ['Foto selfie wajib diambil langsung melalui kamera ponsel, penggunaan foto dari galeri tidak diperbolehkan.'],
                    ],
                ], 422);
            }

            // Larang URL gambar statis eksternal (seperti Unsplash)
            if (!empty($fotoUrl) && (str_contains($fotoUrl, 'images.unsplash.com') || str_contains($fotoUrl, 'unsplash.com'))) {
                return response()->json([
                    'success' => false,
                    'message' => 'Foto selfie tidak sah. Wajib menggunakan kamera langsung perangkat Anda.',
                    'errors'  => [
                        'foto' => ['Foto selfie wajib diambil langsung melalui kamera.'],
                    ],
                ], 422);
            }
        }

        $nowTime = Carbon::now('Asia/Jakarta');
        $todayDate = $nowTime->toDateString();
        $formattedTime = $nowTime->format('Y-m-d H:i:s');
        $dateStr = $nowTime->format('dmy'); // Format DDMMYY

        // Format Jenis Absensi (Uppercase)
        $normSlot = strtolower(str_replace(['_', ' ', '-'], '', $slotType));
        $jenisAbsensi = match ($normSlot) {
            'masuk'           => 'MASUK',
            'istirahatkeluar' => 'ISTIRAHAT_KELUAR',
            'istirahatmasuk'  => 'ISTIRAHAT_MASUK',
            'pulang'          => 'PULANG',
            'luarradius'      => 'LUAR_RADIUS',
            'lembur'          => 'LEMBUR',
            'lemburdinihari'  => 'LEMBUR_DINI_HARI',
            default           => strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', str_replace([' ', '-'], '_', $slotType))),
        };

        // Format Nama: sanitize karakter khusus dan ganti spasi dengan underscore
        $rawName = $userName ?: ($user?->name ?: 'Pegawai');
        $cleanName = preg_replace('/[,.:;*?"<>|\\/\\\\]/', '', $rawName);
        $cleanName = trim(preg_replace('/\s+/', '_', $cleanName), '_');
        if (empty($cleanName)) {
            $cleanName = 'Pegawai';
        }

        // Simpan foto absensi ke direktori network share (\\192.168.0.14\foto\absen\{year}\{month})
        // dan cadangan lokal dengan format berkas: Nama_JENISABSENSI_DDMMYY.ext
        if ($request->hasFile('foto') || $request->hasFile('photo') || $request->hasFile('image')) {
            $uploadedFile = $request->file('foto') ?? $request->file('photo') ?? $request->file('image');
            if ($uploadedFile && $uploadedFile->isValid()) {
                $saved = AttendancePhotoService::saveAttendancePhoto(
                    $uploadedFile,
                    $cleanName,
                    $jenisAbsensi,
                    $nowTime
                );
                if ($saved['success']) {
                    $fotoUrl = $saved['url'];
                }
            }
        } elseif (!empty($fotoUrl) && (str_starts_with($fotoUrl, 'data:image/') || str_contains($fotoUrl, ';base64,'))) {
            $saved = AttendancePhotoService::saveAttendancePhoto(
                $fotoUrl,
                $cleanName,
                $jenisAbsensi,
                $nowTime
            );
            if ($saved['success']) {
                $fotoUrl = $saved['url'];
            }
        }

        // Hitung status keterlambatan sesuai kriteria jam operasional yang ditentukan Superadmin
        $eval = Presensi::evaluatePunctuality(
            $nowTime,
            $slotType,
            $notes,
            $request->input('status')
        );
        $status = $eval['label'];

        // Ambil data kantor penempatan yang dikonfigurasi Superadmin untuk pengguna ini
        $userOffice = $user?->office;
        if (!$userOffice && !empty($user?->office_id)) {
            $userOffice = Office::find($user->office_id);
        }
        if (!$userOffice) {
            $userOffice = Office::where('is_primary', true)->first() ?: Office::where('is_active', true)->first();
        }

        $allowedRadius = (int)($userOffice?->radius ?? 100);

        // Hitung jarak akurat jika koordinat kantor penempatan tersedia (bukan Staff Pusimpel)
        if (!$isStaffPusimpel && $userOffice && $userOffice->latitude && $userOffice->longitude && $latitude && $longitude) {
            $officeLat = (float)$userOffice->latitude;
            $officeLng = (float)$userOffice->longitude;
            $R = 6371000;
            $dLat = deg2rad($officeLat - $latitude);
            $dLng = deg2rad($officeLng - $longitude);
            $a = sin($dLat / 2) * sin($dLat / 2) +
                 cos(deg2rad($latitude)) * cos(deg2rad($officeLat)) *
                 sin($dLng / 2) * sin($dLng / 2);
            $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
            $calculatedMeters = round($R * $c);

            if (empty($request->input('jarak_hq')) || $jarakHq === '10 m') {
                $jarakHq = ($calculatedMeters >= 1000)
                    ? (round($calculatedMeters / 1000, 1) . ' km')
                    : ($calculatedMeters . ' m');
            }
        }

        // Hitung radius sesuai batas radius kantor penempatan yang dikonfigurasi Superadmin
        if (!$isStaffPusimpel) {
            $isWithinRadius = $request->has('is_within_radius') 
                ? (bool)$request->input('is_within_radius') 
                : null;

            if ($isWithinRadius === null) {
                $cleanDist = strtolower(trim((string)$jarakHq));
                if (str_contains($cleanDist, 'km')) {
                    $isWithinRadius = false;
                } elseif (preg_match('/([0-9\.]+)\s*m/', $cleanDist, $m)) {
                    $isWithinRadius = ((float)$m[1] <= (float)$allowedRadius);
                } elseif (isset($calculatedMeters)) {
                    $isWithinRadius = ($calculatedMeters <= $allowedRadius);
                } else {
                    $isWithinRadius = false;
                }
            }

            $tipePengajuan = $request->input('tipe_pengajuan') ?? ($isWithinRadius ? 'dalamRadius' : 'luarRadius');
        } else {
            $isWithinRadius = true;
            $tipePengajuan = 'dalamRadius';
        }

        $isDiniHari = ($nowTime->hour < 7);
        $yesterdayDate = $nowTime->copy()->subDay()->toDateString();
        $targetDate = $todayDate;
        $isOvernightPulang = false;

        if ($slotType === 'pulang' && $isDiniHari) {
            // Cek apakah ada sesi presensi masuk kemarin yang belum dipulangkan
            $yesterdayMasuk = Presensi::where(function ($q) use ($userId, $userNik) {
                    $q->where('pgw_id', $userId)->orWhere('nik', $userNik);
                })
                ->whereDate('tanggal', $yesterdayDate)
                ->where('slot_type', 'masuk')
                ->first();

            $yesterdayPulang = Presensi::where(function ($q) use ($userId, $userNik) {
                    $q->where('pgw_id', $userId)->orWhere('nik', $userNik);
                })
                ->whereDate('tanggal', $yesterdayDate)
                ->where('slot_type', 'pulang')
                ->first();

            if ($yesterdayMasuk && !$yesterdayPulang) {
                // Tautkan langsung ke tanggal shift kemarin agar data siklus presensi kemarin lengkap
                $targetDate = $yesterdayDate;
                $isOvernightPulang = true;
            } elseif (!$request->has('tanggal')) {
                $isOvernightPulang = true;
            }
        }

        if ($request->filled('tanggal')) {
            $targetDate = $request->input('tanggal');
        }

        if ($isOvernightPulang) {
            if (!str_contains(strtoupper($notes), 'LEMBUR')) {
                $notes = trim('[LEMBUR DINI HARI] ' . $notes);
            }
            if ($tipePengajuan !== 'luarRadius') {
                $tipePengajuan = 'lemburDiniHari';
            }
        }

        // Simpan atau perbarui record presensi untuk slot ini
        $presensi = Presensi::updateOrCreate(
            [
                'nik'       => $userNik,
                'tanggal'   => $targetDate,
                'slot_type' => $slotType,
            ],
            [
                'pgw_id'          => $userId,
                'pgw_nama'        => $userName,
                'waktu'           => $formattedTime,
                'lokasi'          => $location,
                'latitude'        => $latitude,
                'longitude'       => $longitude,
                'alamat'          => $alamat,
                'jarak_hq'        => $jarakHq,
                'foto_url'        => $fotoUrl,
                'biometric_score' => $isStaffPusimpel ? 100.0 : (float)($request->input('biometric_score') ?? 99.4),
                'catatan'         => $notes,
                'status'          => $status,
                'approval_status' => $isStaffPusimpel ? 'approved' : ($request->input('approval_status') ?? 'pending'),
                'reviewed_at'     => $isStaffPusimpel ? $formattedTime : null,
                'reviewed_by'     => $isStaffPusimpel ? ($isPusimpelUser ? 'Sistem (Otomatis - Pusimpel)' : 'Sistem (Otomatis - Staff Pusimpel)') : null,
                'tipe_pengajuan'  => $tipePengajuan,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Presensi slot ' . $slotType . ' berhasil dicatat.',
            'data'    => $presensi->toSlotArray(),
        ], 200);
    }

    /**
     * Riwayat Presensi Pegawai
     */
    public function history(Request $request): JsonResponse
    {
        $userId = trim($request->input('user_id') ?? $request->input('nik') ?? '');
        $month = $request->input('month') ?? Carbon::now('Asia/Jakarta')->format('Y-m');
        $actorRole = trim($request->input('actor_role') ?? $request->query('actor_role') ?? '');
        $caller = auth()->user();

        $isAdmin = ($caller && $caller->isDirektur()) || $actorRole === 'direktur';
        $isSuperadmin = ($caller && $caller->isStaffIT()) || $actorRole === 'staffIT';

        // Validasi Hak Akses:
        // 1. Role Pusimpel tidak dapat dilihat pada tampilan admin maupun superadmin
        // 2. Hanya superadmin yang dapat melihat riwayat absensi staff pusimpel, admin tidak bisa
        $pusimpelNiks = User::whereIn('role', ['pusimpel', 'Pusimpel'])->pluck('nik')->toArray();

        if (!empty($userId)) {
            $targetUser = User::where('id', $userId)->orWhere('nik', $userId)->first();
            $isSelf = ($caller && ($caller->id == $targetUser?->id || $caller->nik === $targetUser?->nik));

            // Jika target user adalah role Pusimpel: Admin & Superadmin dilarang melihat riwayatnya
            if ($targetUser && $targetUser->isPusimpel() && !$isSelf) {
                return response()->json([
                    'success' => false,
                    'message' => 'Role Pusimpel tidak dapat dilihat pada tampilan admin/superadmin.',
                    'data'    => [],
                ], 403);
            }

            if ($targetUser && $targetUser->isStaffPusimpel()) {
                if ($isAdmin && !$isSuperadmin && !$isSelf) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Hanya superadmin yang dapat melihat riwayat absensi staff pusimpel, admin tidak memiliki hak akses.',
                        'data'    => [],
                    ], 403);
                }
            }
        }

        $query = Presensi::query();

        if (!empty($userId)) {
            $query->where(function ($q) use ($userId) {
                $q->where('pgw_id', $userId)->orWhere('nik', $userId);
            });
        } else {
            // Pada query rekap/daftar umum:
            // Sembunyikan role Pusimpel dari admin dan superadmin
            if (!empty($pusimpelNiks)) {
                $query->whereNotIn('nik', $pusimpelNiks);
            }
            if ($isAdmin && !$isSuperadmin) {
                // Admin tidak bisa melihat riwayat presensi staff pusimpel
                $staffPusimpelNiks = User::where('role', 'staffPusimpel')->pluck('nik')->toArray();
                $query->whereNotIn('nik', $staffPusimpelNiks);
            }
        }

        if (!empty($month)) {
            $query->where('tanggal', 'like', $month . '%');
        }

        $records = $query->orderBy('tanggal', 'desc')->orderBy('waktu', 'asc')->get();

        return response()->json([
            'success' => true,
            'message' => 'Riwayat presensi berhasil dimuat.',
            'data'    => $records,
        ], 200);
    }

    /**
     * Rekap Statistik Presensi Harian / Bulanan
     */
    public function recap(Request $request): JsonResponse
    {
        $date = $request->input('date') ?? Carbon::now('Asia/Jakarta')->toDateString();
        $actorRole = trim($request->input('actor_role') ?? $request->query('actor_role') ?? '');
        $caller = auth()->user();
        $isAdmin = ($caller && $caller->isDirektur()) || $actorRole === 'direktur';
        $isSuperadmin = ($caller && $caller->isStaffIT()) || $actorRole === 'staffIT';

        $baseQuery = Presensi::whereDate('tanggal', $date);

        // Sembunyikan role Pusimpel dari rekap admin dan superadmin
        $pusimpelNiks = User::whereIn('role', ['pusimpel', 'Pusimpel'])->pluck('nik')->toArray();
        if (!empty($pusimpelNiks)) {
            $baseQuery->whereNotIn('nik', $pusimpelNiks);
        }

        if ($isAdmin && !$isSuperadmin) {
            $staffPusimpelNiks = User::where('role', 'staffPusimpel')->pluck('nik')->toArray();
            $baseQuery->whereNotIn('nik', $staffPusimpelNiks);
        }

        $totalHadir = (clone $baseQuery)->where('slot_type', 'masuk')->count();
        $totalTerlambat = (clone $baseQuery)->where('slot_type', 'masuk')->where('status', 'Terlambat')->count();
        $totalLuarRadius = (clone $baseQuery)->where(function ($q) {
            $q->where('tipe_pengajuan', 'luarRadius')->orWhere('tipe_pengajuan', 'Luar Radius');
        })->count();
        $totalPendingApproval = (clone $baseQuery)->where('approval_status', 'pending')->count();

        return response()->json([
            'success' => true,
            'message' => 'Rekap presensi berhasil dimuat.',
            'data'    => [
                'tanggal'          => $date,
                'total_hadir'      => $totalHadir,
                'total_terlambat'  => $totalTerlambat,
                'total_luar_radius'=> $totalLuarRadius,
                'pending_approval' => $totalPendingApproval,
            ],
        ], 200);
    }
}

