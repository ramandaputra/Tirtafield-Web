<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\Office;
use App\Models\Presensi;
use App\Models\SystemSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class WebDashboardController extends Controller
{
    /**
     * Tampilan Splash Screen (Matching Flutter SplashScreen.dart)
     */
    public function splash()
    {
        return view('auth.splash');
    }

    /**
     * Tampilan Login Web
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('web.dashboard');
        }

        return view('auth.login');
    }

    /**
     * Proses Login Web
     */
    public function doLogin(Request $request)
    {
        $request->validate([
            'nik' => 'required',
            'pin' => 'required',
        ], [
            'nik.required' => 'Silakan masukkan NIK terlebih dahulu.',
            'pin.required' => 'PIN Tidak Dikenali',
        ]);

        $nik = trim($request->input('nik'));
        $pin = trim($request->input('pin'));

        $user = User::where('is_active', true)
            ->where(function ($q) use ($nik) {
                $q->where('nik', $nik)
                  ->orWhere('email', $nik);
            })
            ->first();

        if (!$user) {
            $msg = 'Pengguna dengan NIP/NIK tersebut tidak ditemukan.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                    'errors'  => [
                        'nik' => [$msg],
                    ],
                ], 422);
            }
            return back()->withErrors([
                'nik' => $msg,
            ])->withInput($request->only('nik'));
        }

        if (!$user->verifySecret($pin)) {
            $msg = 'PIN Tidak Dikenali';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                    'errors'  => [
                        'pin' => [$msg],
                        'nik' => [$msg],
                    ],
                ], 422);
            }
            return back()->withErrors([
                'pin' => $msg,
                'nik' => $msg,
            ])->withInput($request->only('nik'));
        }

        Auth::login($user, $request->boolean('remember'));
        Session::regenerate();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'redirect' => route('web.dashboard'),
                'message'  => 'Selamat datang kembali, ' . $user->name . '!',
            ]);
        }

        return redirect()->intended(route('web.dashboard'))->with('success', 'Selamat datang kembali, ' . $user->name . '!');
    }

    /**
     * Switch Role Demo (Persis seperti Demo Switch Role pada Flutter main_shell.dart)
     */
    public function switchRole(string $role)
    {
        $nikMap = [
            'karyawan'      => User::where('nik', 'EMP001')->exists() ? 'EMP001' : 'K202609',
            'direktur'      => 'D001',
            'staffIT'       => 'P242101',
            'staffPusimpel' => 'SP001',
            'pusimpel'      => 'PMP001',
        ];

        $targetNik = $nikMap[$role] ?? 'P242101';
        $user = User::where('nik', $targetNik)->first()
             ?? User::where('role', $role)->first();

        if ($user) {
            Auth::login($user);
            Session::regenerate();
            return redirect()->route('web.dashboard')->with('success', 'Berhasil beralih ke tampilan role: ' . strtoupper($role));
        }

        return redirect()->route('web.dashboard')->withErrors(['error' => 'Akun untuk role tersebut tidak ditemukan.']);
    }

    /**
     * Logout Web
     */
    public function doLogout(Request $request)
    {
        Auth::logout();
        Session::invalidate();
        Session::regenerateToken();
        return redirect()->route('web.login')->with('info', 'Anda telah berhasil keluar.');
    }

    /**
     * Dashboard Utama (Direktur / Staff IT / Karyawan)
     */
    public function dashboard()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $user = Auth::user();

        // Cari kantor penempatan pengguna
        $userOffice = null;
        if (!empty($user->office_id)) {
            $userOffice = Office::find($user->office_id);
        }
        if (!$userOffice && !empty($user->office_name)) {
            $userOffice = Office::where('nama_kantor', 'like', '%' . $user->office_name . '%')->first();
        }
        if (!$userOffice) {
            $userOffice = Office::where('is_primary', true)->first() ?: Office::where('is_active', true)->first();
        }

        $offices = Office::where('is_active', true)->get();
        $systemSettings = SystemSetting::getAllSettings();

        // Normalisasi struktur operational_hours & geofencing agar identik dengan model Flutter
        $defaultDailySchedules = [
            ['day_of_week' => 1, 'day_name' => 'Senin', 'is_work_day' => true, 'masuk' => '08:00', 'istirahat_keluar' => '12:00', 'istirahat_masuk' => '13:00', 'pulang' => '17:00', 'toleransi_menit' => 15],
            ['day_of_week' => 2, 'day_name' => 'Selasa', 'is_work_day' => true, 'masuk' => '08:00', 'istirahat_keluar' => '12:00', 'istirahat_masuk' => '13:00', 'pulang' => '17:00', 'toleransi_menit' => 15],
            ['day_of_week' => 3, 'day_name' => 'Rabu', 'is_work_day' => true, 'masuk' => '08:00', 'istirahat_keluar' => '12:00', 'istirahat_masuk' => '13:00', 'pulang' => '17:00', 'toleransi_menit' => 15],
            ['day_of_week' => 4, 'day_name' => 'Kamis', 'is_work_day' => true, 'masuk' => '08:00', 'istirahat_keluar' => '12:00', 'istirahat_masuk' => '13:00', 'pulang' => '17:00', 'toleransi_menit' => 15],
            ['day_of_week' => 5, 'day_name' => 'Jumat', 'is_work_day' => true, 'masuk' => '08:00', 'istirahat_keluar' => '11:30', 'istirahat_masuk' => '13:30', 'pulang' => '17:00', 'toleransi_menit' => 15],
            ['day_of_week' => 6, 'day_name' => 'Sabtu', 'is_work_day' => true, 'is_weekend' => true, 'masuk' => 'Fleksibel', 'istirahat_keluar' => null, 'istirahat_masuk' => null, 'pulang' => 'Fleksibel', 'toleransi_menit' => 0],
            ['day_of_week' => 7, 'day_name' => 'Minggu', 'is_work_day' => true, 'is_weekend' => true, 'masuk' => 'Fleksibel', 'istirahat_keluar' => null, 'istirahat_masuk' => null, 'pulang' => 'Fleksibel', 'toleransi_menit' => 0],
        ];

        if (empty($systemSettings['operational_hours']['daily_schedules'])) {
            $systemSettings['operational_hours']['daily_schedules'] = $defaultDailySchedules;
        }

        // Tentukan jadwal jam operasional hari ini sesuai konfigurasi Superadmin
        $dayOfWeekIso = Carbon::now('Asia/Jakarta')->dayOfWeekIso; // 1 = Senin, ..., 7 = Minggu
        $isWeekend = ($dayOfWeekIso >= 6);

        $todaySchedule = null;
        foreach ($systemSettings['operational_hours']['daily_schedules'] as $ds) {
            if (($ds['day_of_week'] ?? 0) === $dayOfWeekIso) {
                $todaySchedule = $ds;
                break;
            }
        }
        if (!$todaySchedule) {
            $todaySchedule = $defaultDailySchedules[$dayOfWeekIso - 1] ?? $defaultDailySchedules[0];
        }

        // Khusus hari Sabtu dan Minggu tidak ditentukan jam masuk dan jam pulang (fleksibel)
        if ($isWeekend) {
            $todaySchedule['is_work_day'] = true;
            $todaySchedule['is_weekend'] = true;
            $todaySchedule['masuk'] = 'Fleksibel';
            $todaySchedule['pulang'] = 'Fleksibel';
            $todaySchedule['toleransi_menit'] = 0;
            $todaySchedule['istirahat_keluar'] = null;
            $todaySchedule['istirahat_masuk'] = null;
        }
        if (!isset($systemSettings['operational_hours']['auto_lock_outside'])) {
            $systemSettings['operational_hours']['auto_lock_outside'] = true;
        }

        if (empty($systemSettings['geofencing']['offices']) || count($systemSettings['geofencing']['offices']) === 0) {
            $systemSettings['geofencing']['offices'] = $offices->map(fn($o) => [
                'id'         => (string)$o->id,
                'name'       => $o->nama_kantor,
                'address'    => $o->alamat ?? '',
                'latitude'   => (float)$o->latitude,
                'longitude'  => (float)$o->longitude,
                'radius'     => (int)$o->radius,
                'is_primary' => (bool)$o->is_primary,
            ])->toArray();
        }
        if (empty($systemSettings['geofencing']['active_office_id'])) {
            $primary = collect($systemSettings['geofencing']['offices'])->firstWhere('is_primary', true);
            $systemSettings['geofencing']['active_office_id'] = $primary['id'] ?? ($systemSettings['geofencing']['offices'][0]['id'] ?? 'hq');
        }

        $nowJakarta = Carbon::now('Asia/Jakarta');
        $isDiniHari = ($nowJakarta->hour < 7);
        $yesterday = $nowJakarta->copy()->subDay()->toDateString();
        $isOvernightActive = false;

        // 4 Slot Presensi Pengguna Login Hari Ini
        $mySlots = [
            'masuk'           => null,
            'istirahatKeluar' => null,
            'istirahatMasuk'  => null,
            'pulang'          => null,
        ];
        if ($user) {
            $myRecords = Presensi::where(function ($q) use ($user) {
                    $q->where('pgw_id', $user->id)
                      ->orWhere('nik', $user->nik);
                })
                ->whereDate('tanggal', $today)
                ->get();

            foreach ($myRecords as $r) {
                if (array_key_exists($r->slot_type, $mySlots)) {
                    $mySlots[$r->slot_type] = $r->toSlotArray();
                }
            }

            // Karyawan yang lembur hingga ganti hari dan pulang saat dini hari
            if ($isDiniHari) {
                $yesterdayMasuk = Presensi::where(function ($q) use ($user) {
                        $q->where('pgw_id', $user->id)
                          ->orWhere('nik', $user->nik);
                    })
                    ->whereDate('tanggal', $yesterday)
                    ->where('slot_type', 'masuk')
                    ->first();

                $yesterdayPulang = Presensi::where(function ($q) use ($user) {
                        $q->where('pgw_id', $user->id)
                          ->orWhere('nik', $user->nik);
                    })
                    ->whereDate('tanggal', $yesterday)
                    ->where('slot_type', 'pulang')
                    ->first();

                $diniHariPulangToday = Presensi::where(function ($q) use ($user) {
                        $q->where('pgw_id', $user->id)
                          ->orWhere('nik', $user->nik);
                    })
                    ->whereDate('tanggal', $today)
                    ->where('slot_type', 'pulang')
                    ->whereTime('waktu', '<', '07:00:00')
                    ->first();

                if ($yesterdayMasuk && !$yesterdayPulang && !$diniHariPulangToday && empty($mySlots['pulang'])) {
                    $isOvernightActive = true;
                } elseif ($diniHariPulangToday && empty($mySlots['pulang'])) {
                    $mySlots['pulang'] = $diniHariPulangToday->toSlotArray();
                } elseif ($yesterdayPulang && empty($mySlots['pulang']) && Carbon::parse($yesterdayPulang->waktu)->isToday()) {
                    $mySlots['pulang'] = $yesterdayPulang->toSlotArray();
                }
            }
        }

        // Riwayat presensi & permohonan pribadi
        $myHistory = Presensi::where(function ($q) use ($user) {
                $q->where('pgw_id', $user->id)
                  ->orWhere('nik', $user->nik);
            })
            ->orderBy('tanggal', 'desc')
            ->orderBy('waktu', 'desc')
            ->take(20)
            ->get();

        $myApprovals = Presensi::where(function ($q) use ($user) {
                $q->where('pgw_id', $user->id)
                  ->orWhere('nik', $user->nik);
            })
            ->whereNotNull('approval_status')
            ->where('approval_status', '!=', '')
            ->orderBy('id', 'desc')
            ->take(10)
            ->get();

        // Pengajuan approval diambil langsung dari database tirtafield tabel presensi
        // Aturan Hak Akses:
        // 1. Role "Pusimpel" tidak dapat dilihat pada tampilan admin/superadmin bahkan log activitynya
        // 2. Hanya superadmin (staffIT) yang dapat melihat riwayat absensi staff pusimpel, admin (direktur) tidak bisa
        $isAdmin = $user && $user->isDirektur() && !$user->isStaffIT();
        $pusimpelNiks = User::whereIn('role', ['pusimpel', 'Pusimpel'])->pluck('nik')->toArray();
        $staffPusimpelNiks = User::where('role', 'staffPusimpel')->pluck('nik')->toArray();

        // NIK yang disembunyikan dari tampilan manajerial:
        // Bagi Admin (Direktur): sembunyikan role Pusimpel dan role Staff Pusimpel
        // Bagi Superadmin (Staff IT): sembunyikan role Pusimpel
        $hiddenNiks = $isAdmin 
            ? array_unique(array_merge($pusimpelNiks, $staffPusimpelNiks)) 
            : $pusimpelNiks;

        // 1. Pending: Semua pengajuan yang masih menunggu persetujuan
        $pendingApprovalsQuery = Presensi::with('user.office')
            ->whereRaw('LOWER(approval_status) = ?', ['pending']);
        if (!empty($hiddenNiks)) {
            $pendingApprovalsQuery->whereNotIn('nik', $hiddenNiks);
        }
        $pendingApprovals = $pendingApprovalsQuery->orderBy('id', 'desc')->get();

        // 2. Disetujui (Approved): Setelah berganti hari, data tersimpan di database tetapi tidak muncul lagi di tampilan admin/superadmin (hanya tampil jika disetujui/tercatat hari ini)
        $approvedApprovalsQuery = Presensi::with('user.office')
            ->whereRaw('LOWER(approval_status) = ?', ['approved'])
            ->where(function ($q) use ($today) {
                $q->whereDate('reviewed_at', $today)
                  ->orWhere(function ($sub) use ($today) {
                      $sub->whereNull('reviewed_at')
                          ->whereDate('tanggal', $today);
                  });
            });
        if (!empty($hiddenNiks)) {
            $approvedApprovalsQuery->whereNotIn('nik', $hiddenNiks);
        }
        $approvedApprovals = $approvedApprovalsQuery->orderBy('id', 'desc')->get();

        // 3. Ditolak (Rejected): Setelah berganti hari, data tersimpan di database tetapi tidak muncul lagi di tampilan admin/superadmin (hanya tampil jika ditolak/tercatat hari ini)
        $rejectedApprovalsQuery = Presensi::with('user.office')
            ->whereRaw('LOWER(approval_status) = ?', ['rejected'])
            ->where(function ($q) use ($today) {
                $q->whereDate('reviewed_at', $today)
                  ->orWhere(function ($sub) use ($today) {
                      $sub->whereNull('reviewed_at')
                          ->whereDate('tanggal', $today);
                  });
            });
        if (!empty($hiddenNiks)) {
            $rejectedApprovalsQuery->whereNotIn('nik', $hiddenNiks);
        }
        $rejectedApprovals = $rejectedApprovalsQuery->orderBy('id', 'desc')->get();

        // Data Manajerial & Monitoring
        $statsHadirQuery = Presensi::whereDate('tanggal', $today)->where('slot_type', 'masuk');
        $statsTepatQuery = Presensi::whereDate('tanggal', $today)->where('slot_type', 'masuk')->where('status', 'NOT LIKE', '%Terlambat%');
        $statsTerlambatQuery = Presensi::whereDate('tanggal', $today)->where('slot_type', 'masuk')->where('status', 'LIKE', '%Terlambat%');
        if (!empty($hiddenNiks)) {
            $statsHadirQuery->whereNotIn('nik', $hiddenNiks);
            $statsTepatQuery->whereNotIn('nik', $hiddenNiks);
            $statsTerlambatQuery->whereNotIn('nik', $hiddenNiks);
        }

        $terlambatHariIni = $statsTerlambatQuery->count();
        $stats = [
            'total_karyawan'     => User::where('is_active', true)->where('role', 'karyawan')->count(),
            'hadir_hari_ini'     => $statsHadirQuery->count(),
            'tepat_waktu'        => $statsTepatQuery->count(),
            'terlambat_hari_ini' => $terlambatHariIni,
            'terlambat'          => $terlambatHariIni,
            'pending_approval'   => $pendingApprovals->count(),
            'approved_count'     => $approvedApprovals->count(),
            'rejected_count'     => $rejectedApprovals->count(),
        ];

        // Daftar aktivitas presensi hari ini (termasuk kepulangan lembur yang dicatat dini hari ini)
        $recentAttendancesQuery = Presensi::with('user.office')
            ->where(function ($q) use ($today) {
                $q->whereDate('tanggal', $today)
                  ->orWhereDate('waktu', $today);
            });
        if (!empty($hiddenNiks)) {
            $recentAttendancesQuery->whereNotIn('nik', $hiddenNiks);
        }
        $recentAttendances = $recentAttendancesQuery->orderBy('waktu', 'desc')
            ->take(25)
            ->get();

        // Daftar seluruh pegawai yang dapat dilihat admin/superadmin: sembunyikan role Pusimpel
        $allEmployees = User::where('is_active', true)
            ->whereNotIn('role', ['pusimpel', 'Pusimpel'])
            ->orderBy('id', 'asc')
            ->get();
        $bidangList = Bidang::with('seksi')->orderBy('urutan', 'asc')->get();

        return view('dashboard.index', compact(
            'stats',
            'recentAttendances',
            'pendingApprovals',
            'approvedApprovals',
            'rejectedApprovals',
            'today',
            'mySlots',
            'myHistory',
            'myApprovals',
            'userOffice',
            'offices',
            'systemSettings',
            'allEmployees',
            'bidangList',
            'todaySchedule',
            'isOvernightActive',
            'isWeekend'
        ));
    }

    /**
     * Halaman Manajemen Pegawai
     */
    public function employees(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $q = trim($request->input('q', ''));
        $role = trim($request->input('role', ''));
        $department = trim($request->input('department', ''));

        // Role Pusimpel tidak dapat dilihat pada tampilan admin/superadmin
        $query = User::with('office')
            ->where('is_active', true)
            ->whereNotIn('role', ['pusimpel', 'Pusimpel']);

        if (!empty($q)) {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('nik', 'like', "%{$q}%")
                    ->orWhere('department', 'like', "%{$q}%")
                    ->orWhere('position', 'like', "%{$q}%");
            });
        }

        if (!empty($role)) {
            $query->where('role', $role);
        }

        if (!empty($department)) {
            $query->where('department', $department);
        }

        $employees = $query->orderBy('role', 'asc')->orderBy('name', 'asc')->paginate(15);
        $offices = Office::where('is_active', true)->get();
        $bidangList = Bidang::with('seksi')->orderBy('urutan', 'asc')->get();

        return view('employees.index', compact('employees', 'offices', 'bidangList', 'q', 'role', 'department'));
    }

    /**
     * Halaman Manajemen Approval
     */
    public function approvals(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $user = Auth::user();
        $isAdmin = $user && $user->isDirektur() && !$user->isStaffIT();
        $status = $request->input('status', 'all');
        $query = Presensi::with('user.office');
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // Role Pusimpel tidak dapat dilihat pada tampilan approval admin maupun superadmin
        $pusimpelNiks = User::whereIn('role', ['pusimpel', 'Pusimpel'])->pluck('nik')->toArray();
        if ($isAdmin) {
            $staffPusimpelNiks = User::where('role', 'staffPusimpel')->pluck('nik')->toArray();
            $hiddenNiks = array_unique(array_merge($pusimpelNiks, $staffPusimpelNiks));
        } else {
            $hiddenNiks = $pusimpelNiks;
        }

        if (!empty($hiddenNiks)) {
            $query->whereNotIn('nik', $hiddenNiks);
        }

        if ($status === 'pending') {
            $query->whereRaw('LOWER(approval_status) = ?', ['pending']);
        } elseif ($status === 'approved') {
            $query->whereRaw('LOWER(approval_status) = ?', ['approved'])
                  ->where(function ($q) use ($today) {
                      $q->whereDate('reviewed_at', $today)
                        ->orWhere(function ($sub) use ($today) {
                            $sub->whereNull('reviewed_at')
                                ->whereDate('tanggal', $today);
                        });
                  });
        } elseif ($status === 'rejected') {
            $query->whereRaw('LOWER(approval_status) = ?', ['rejected'])
                  ->where(function ($q) use ($today) {
                      $q->whereDate('reviewed_at', $today)
                        ->orWhere(function ($sub) use ($today) {
                            $sub->whereNull('reviewed_at')
                                ->whereDate('tanggal', $today);
                        });
                  });
        } else {
            // 'all': semua yang pending (termasuk hari sebelumnya), dan approved/rejected hanya untuk hari ini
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
        }

        $approvals = $query->orderBy('id', 'desc')->paginate(15);
        $userOffice = Office::where('is_active', true)->first();

        return view('approvals.index', compact('approvals', 'status', 'userOffice'));
    }

    /**
     * Halaman Pengaturan Sistem (4 Slot Jam Kerja & Geofencing)
     */
    public function settings()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $settings = SystemSetting::getAllSettings();
        $offices = Office::where('is_active', true)->get();

        return view('settings.index', compact('settings', 'offices'));
    }
}

