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

class ApprovalController extends Controller
{
    /**
     * Legacy Router untuk endpoint /api/approval.php
     */
    public function legacyRouter(Request $request): JsonResponse
    {
        $action = $request->input('action') ?? $request->query('action') ?? 'list';

        return match ($action) {
            'list'   => $this->list($request),
            'submit' => $this->submit($request),
            'review' => $this->review($request),
            default  => response()->json([
                'success' => false,
                'message' => 'Action tidak valid: ' . $action,
                'data'    => null,
            ], 400),
        };
    }

    /**
     * Daftar Permohonan & Approval Presensi
     */
    public function list(Request $request): JsonResponse
    {
        $userId = trim($request->input('user_id') ?? $request->query('user_id') ?? '');
        $role   = trim($request->input('role') ?? $request->query('role') ?? 'karyawan');
        $actorRole = trim($request->input('actor_role') ?? $request->query('actor_role') ?? '');
        $caller = auth()->user();

        $isAdmin = ($caller && $caller->isDirektur()) || $role === 'direktur' || $actorRole === 'direktur';
        $isSuperadmin = ($caller && $caller->isStaffIT()) || $role === 'staffIT' || $actorRole === 'staffIT';

        // Validasi Otorisasi:
        // 1. Role Pusimpel tidak dapat dilihat pada tampilan admin/superadmin
        // 2. Hanya superadmin yang dapat melihat riwayat absensi staff pusimpel, admin tidak bisa
        $pusimpelNiks = User::whereIn('role', ['pusimpel', 'Pusimpel'])->pluck('nik')->toArray();

        if (!empty($userId)) {
            $targetUser = User::where('id', $userId)->orWhere('nik', $userId)->first();
            $isSelf = ($caller && ($caller->id == $targetUser?->id || $caller->nik === $targetUser?->nik));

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

        $query = Presensi::whereNotNull('approval_status')
            ->where('approval_status', '!=', '');

        // Jika role karyawan, staffPusimpel, atau pusimpel, batasi hanya permohonan miliknya sendiri
        if (in_array($role, ['karyawan', 'staffPusimpel', 'pusimpel']) && !empty($userId)) {
            $query->where(function ($q) use ($userId) {
                $q->where('pgw_id', $userId)
                  ->orWhere('nik', $userId);
            });
        } else {
            // Tampilan admin/superadmin: setelah berganti hari, disetujui/ditolak tidak muncul lagi (hanya hari ini)
            $today = Carbon::now('Asia/Jakarta')->toDateString();
            $query->where(function ($q) use ($today) {
                $q->whereRaw('LOWER(approval_status) = ?', ['pending'])
                  ->orWhere(function ($sub) use ($today) {
                      $sub->whereIn('approval_status', ['approved', 'rejected'])
                          ->where(function ($dateQ) use ($today) {
                              $dateQ->whereDate('reviewed_at', $today)
                                    ->orWhere(function ($nullQ) use ($today) {
                                        $nullQ->whereNull('reviewed_at')
                                              ->whereDate('tanggal', $today);
                                    });
                          });
                  });
            });

            // Sembunyikan role Pusimpel dari tampilan admin dan superadmin
            if (!empty($pusimpelNiks)) {
                $query->whereNotIn('nik', $pusimpelNiks);
            }

            if ($isAdmin && !$isSuperadmin) {
                // Admin tidak bisa melihat riwayat presensi / pengajuan approval staff pusimpel
                $staffPusimpelNiks = User::where('role', 'staffPusimpel')->pluck('nik')->toArray();
                $query->whereNotIn('nik', $staffPusimpelNiks);
            }
        }

        $records = $query->orderBy('waktu', 'desc')->orderBy('id', 'desc')->get();

        // Ambil data users dan offices untuk enrich respons
        $userNiks = $records->pluck('nik')->filter()->unique();
        $users = User::with('office')->whereIn('nik', $userNiks)->get()->keyBy('nik');

        $result = [];
        foreach ($records as $p) {
            $u = $users->get($p->nik);

            $formattedTime = date('H:i', strtotime((string)$p->waktu)) . ' WIB';
            $officeName = $u?->office?->nama_kantor ?? $u?->office_name ?? 'Kantor Pusat PERUMDA Tirta Kepri Tanjung Pinang';

            $result[] = [
                'id'                   => (string)$p->id,
                'user_id'              => (string)$p->pgw_id,
                'pgw_id'               => (string)$p->pgw_id,
                'user_nip'             => (string)$p->nik,
                'nik'                  => (string)$p->nik,
                'user_name'            => (string)($p->pgw_nama ?: ($u?->name ?? 'Pegawai')),
                'pgw_nama'             => (string)($p->pgw_nama ?: ($u?->name ?? 'Pegawai')),
                'user_department'      => $u?->department ?? 'Operasional Lapangan',
                'type'                 => (string)$p->slot_type,
                'slot_type'            => (string)$p->slot_type,
                'tipe_pengajuan'       => (string)$p->tipe_pengajuan,
                'title'                => $p->slot_label . ' (' . ($p->tipe_pengajuan === 'luarRadius' ? 'Luar Radius' : 'Lapangan') . ')',
                'reason'               => (string)$p->catatan,
                'catatan'              => (string)$p->catatan,
                'status'               => strtolower((string)$p->approval_status),
                'approval_status'      => (string)$p->approval_status,
                'attendance_status'    => (string)$p->status,
                'tanggal'              => $p->tanggal ? $p->tanggal->format('Y-m-d') : Carbon::now('Asia/Jakarta')->toDateString(),
                'start_date'           => (string)$p->waktu,
                'end_date'             => (string)$p->waktu,
                'submitted_at'         => (string)($p->created_at ? $p->created_at->format('Y-m-d H:i:s') : $p->waktu),
                'slot_type'            => (string)$p->slot_type,
                'waktu'                => (string)$p->waktu,
                'attendance_time'      => $formattedTime,
                'lokasi'               => (string)$p->lokasi,
                'location_name'        => (string)$p->lokasi,
                'latitude'             => $p->latitude ? (float)$p->latitude : 0.92031,
                'longitude'            => $p->longitude ? (float)$p->longitude : 104.46069,
                'alamat'               => (string)$p->alamat,
                'jarak_hq'             => (string)$p->jarak_hq,
                'distance_hq'          => (string)$p->jarak_hq,
                'foto_url'             => (string)$p->foto_url,
                'is_late'              => $p->is_late,
                'isLate'               => $p->is_late,
                'late_reason'          => $p->late_reason,
                'lateReason'           => $p->late_reason,
                'late_minutes'         => $p->late_minutes,
                'lateMinutes'          => $p->late_minutes,
                'clean_purpose'        => $p->clean_purpose,
                'cleanPurpose'         => $p->clean_purpose,
                'reviewed_by'          => $p->reviewed_by,
                'reviewed_at'          => $p->reviewed_at ? $p->reviewed_at->format('Y-m-d H:i:s') : null,
                'review_notes'         => $p->review_notes,
                'resolved_user_name'   => $u?->name ?? $p->pgw_nama,
                'resolved_department'  => $u?->department ?? 'Bidang Lapangan',
                'resolved_position'    => $u?->position ?? 'Petugas Lapangan',
                'resolved_role'        => $u?->role ?? 'karyawan',
                'resolved_office_name' => $officeName,
                'office_placement'     => $officeName,
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'Daftar approval presensi berhasil dimuat.',
            'data'    => $result,
        ], 200);
    }

    /**
     * Submit Pengajuan Permohonan (Cuti, Izin, Sakit, Lembur, Koreksi Absen, Presensi Luar Radius)
     */
    public function submit(Request $request): JsonResponse
    {
        $userId        = $request->input('user_id') ?? $request->input('pgw_id') ?? auth()->id() ?? '';
        $nik           = $request->input('nik') ?? $request->input('user_nip') ?? $request->input('user_nup') ?? auth()->user()?->nik ?? '';
        $name          = $request->input('user_name') ?? $request->input('pgw_nama') ?? $request->input('name') ?? auth()->user()?->name ?? '';
        $rawSlot       = $request->input('slot_type') ?? $request->input('type') ?? 'masuk';
        $slotType      = match (strtolower(trim((string)$rawSlot))) {
            'istirahatkeluar', 'istirahat_keluar' => 'istirahatKeluar',
            'istirahatmasuk', 'istirahat_masuk'   => 'istirahatMasuk',
            'pulang'                              => 'pulang',
            default                               => 'masuk',
        };
        $tipePengajuan = $request->input('tipe_pengajuan') ?? 'luarRadius';
        
        $startDate     = $request->input('start_date') ?? $request->input('tanggal');
        $tanggal       = $startDate ? Carbon::parse($startDate)->toDateString() : Carbon::now('Asia/Jakarta')->toDateString();
        
        $waktu         = $request->input('waktu') ?? Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s');
        if (strlen($waktu) <= 8) {
            $waktu = $tanggal . ' ' . $waktu;
        }

        $lokasi        = $request->input('lokasi') ?? $request->input('location_name') ?? $request->input('location') ?? 'Pengajuan Permohonan';
        $catatan       = $request->input('catatan') ?? $request->input('reason') ?? $request->input('alasan') ?? '';
        $lateReasonInput = trim((string)($request->input('late_reason') ?? $request->input('alasan_terlambat') ?? ''));
        if (!empty($lateReasonInput) && !str_contains($catatan, '[TERLAMBAT')) {
            $catatan = trim("[TERLAMBAT: {$lateReasonInput}] " . $catatan);
        }
        $jarakHq       = $request->input('jarak_hq') ?? $request->input('distance_hq') ?? '0 m';
        $fotoUrl       = $request->input('foto_url') ?? $request->input('attachment_url') ?? $request->input('foto') ?? '';

        $user = User::where('id', $userId)->orWhere('nik', $nik ?: $userId)->first();
        if ($user) {
            $userId = (string)$user->id;
            $nik    = $user->nik;
            $name   = $name ?: $user->name;
        }

        $isPusimpel = ($user && $user->isPusimpel())
            || (auth()->check() && auth()->user()->isPusimpel())
            || $request->boolean('is_pusimpel');

        $isStaffPusimpel = ($user && $user->isStaffPusimpel())
            || (auth()->check() && auth()->user()->isStaffPusimpel())
            || $isPusimpel
            || $request->input('verify_mode') === 'PIN'
            || $request->boolean('is_staff_pusimpel');

        // Simpan foto pengajuan ke direktori network share (\\192.168.0.14\foto\absen\{year}\{month})
        // dan cadangan lokal dengan format berkas: Nama_JENISABSENSI_DDMMYY.ext
        $rawPhoto = null;
        if ($request->hasFile('foto') || $request->hasFile('photo') || $request->hasFile('image') || $request->hasFile('attachment')) {
            $rawPhoto = $request->file('foto') ?? $request->file('photo') ?? $request->file('image') ?? $request->file('attachment');
        } elseif (!empty($fotoUrl) && (str_starts_with($fotoUrl, 'data:image/') || str_contains($fotoUrl, ';base64,'))) {
            $rawPhoto = $fotoUrl;
        }

        if ($rawPhoto) {
            $rawName = $name ?: ($user?->name ?: 'Pegawai');
            $cleanName = preg_replace('/[,.:;*?"<>|\\/\\\\]/', '', $rawName);
            $cleanName = trim(preg_replace('/\s+/', '_', $cleanName), '_');
            if (empty($cleanName)) {
                $cleanName = 'Pegawai';
            }

            $normType = strtolower(str_replace(['_', ' ', '-'], '', $tipePengajuan ?: $slotType));
            $jenisAbsensi = match ($normType) {
                'luarradius'      => 'LUAR_RADIUS',
                'lembur'          => 'LEMBUR',
                'lemburdinihari'  => 'LEMBUR_DINI_HARI',
                'izin'            => 'IZIN',
                'sakit'           => 'SAKIT',
                'cuti'            => 'CUTI',
                'masuk'           => 'MASUK',
                'istirahatkeluar' => 'ISTIRAHAT_KELUAR',
                'istirahatmasuk'  => 'ISTIRAHAT_MASUK',
                'pulang'          => 'PULANG',
                default           => strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', str_replace([' ', '-'], '_', $tipePengajuan ?: $slotType))),
            };

            $carbonDate = Carbon::parse($tanggal);
            $saved = AttendancePhotoService::saveAttendancePhoto(
                $rawPhoto,
                $cleanName,
                $jenisAbsensi,
                $carbonDate
            );

            if ($saved['success']) {
                $fotoUrl = $saved['url'];
            }
        }

        $presensi = Presensi::create([
            'pgw_id'          => $userId ?: '1',
            'nik'             => $nik ?: 'EMP001',
            'pgw_nama'        => $name ?: 'Karyawan Lapangan',
            'tanggal'         => $tanggal,
            'slot_type'       => $slotType,
            'waktu'           => $waktu,
            'lokasi'          => $lokasi,
            'latitude'        => $request->filled('latitude') ? (float)$request->input('latitude') : 0.92031,
            'longitude'       => $request->filled('longitude') ? (float)$request->input('longitude') : 104.46069,
            'alamat'          => $request->input('alamat') ?? $lokasi,
            'jarak_hq'        => $jarakHq,
            'foto_url'        => $fotoUrl,
            'biometric_score' => $isStaffPusimpel ? 100.0 : 99.4,
            'catatan'         => $catatan,
            'status'          => 'Tepat Waktu',
            'approval_status' => $isStaffPusimpel ? 'approved' : 'pending',
            'reviewed_by'     => $isStaffPusimpel ? ($isPusimpel ? 'Sistem (Otomatis - Pusimpel)' : 'Sistem (Otomatis - Staff Pusimpel)') : null,
            'reviewed_at'     => $isStaffPusimpel ? Carbon::now('Asia/Jakarta') : null,
            'tipe_pengajuan'  => $tipePengajuan,
        ]);

        return response()->json([
            'success' => true,
            'message' => $isStaffPusimpel ? 'Presensi berhasil dicatat dan otomatis disetujui.' : 'Pengajuan presensi berhasil disimpan ke sistem.',
            'data'    => [
                'id'        => (string)$presensi->id,
                'status'    => $isStaffPusimpel ? 'approved' : 'pending',
                'slot_type' => $slotType,
                'waktu'     => $waktu,
            ],
        ], 200);
    }

    /**
     * Review Pengajuan oleh Direktur / Admin (Approve / Reject)
     */
    public function review(Request $request): JsonResponse
    {
        $id       = (int)($request->input('approval_id') ?? $request->input('id') ?? 0);
        $status   = trim($request->input('status') ?? 'approved'); // approved / rejected
        $reviewer = trim($request->input('reviewer_name') ?? 'IR. H. ABDUL KHOLIK F, M.M.');
        $notes    = trim($request->input('notes') ?? $request->input('review_notes') ?? '');

        if ($id <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'ID pengajuan presensi tidak valid.',
                'data'    => null,
            ], 400);
        }

        $presensi = Presensi::find($id);
        if (!$presensi) {
            return response()->json([
                'success' => false,
                'message' => 'Data pengajuan presensi tidak ditemukan.',
                'data'    => null,
            ], 404);
        }

        // Role Pusimpel dan Staff Pusimpel tidak memerlukan persetujuan
        $targetUser = User::where('nik', $presensi->nik)->orWhere('id', $presensi->pgw_id)->first();
        if ($targetUser && $targetUser->isPusimpel()) {
            return response()->json([
                'success' => false,
                'message' => 'Presensi role Pusimpel otomatis disetujui dan tidak dapat diubah oleh admin/superadmin.',
                'data'    => null,
            ], 403);
        }

        if ($targetUser && $targetUser->isStaffPusimpel()) {
            return response()->json([
                'success' => false,
                'message' => 'Presensi Staff Pusimpel otomatis disetujui dan tidak memerlukan persetujuan.',
                'data'    => null,
            ], 403);
        }

        $presensi->approval_status = $status;
        $presensi->reviewed_by     = $reviewer;
        $presensi->reviewed_at     = Carbon::now('Asia/Jakarta');
        $presensi->review_notes    = $notes;
        $presensi->save();

        return response()->json([
            'success' => true,
            'message' => 'Status pengajuan presensi berhasil diperbarui.',
            'data'    => [
                'id'     => (string)$presensi->id,
                'status' => $status,
            ],
        ], 200);
    }
}

