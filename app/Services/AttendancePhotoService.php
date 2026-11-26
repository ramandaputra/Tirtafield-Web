<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AttendancePhotoService
{
    /**
     * Path UNC jaringan ke folder foto absensi.
     */
    public const BASE_NETWORK_DIR = '\\\\192.168.0.14\\foto\\absen';

    /**
     * Daftar nama bulan dalam Bahasa Indonesia.
     */
    public const BULAN_INDO = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Dapatkan nama bulan Bahasa Indonesia berdasarkan nomor bulan (1-12).
     */
    public static function getBulanIndo(?int $monthNumber = null): string
    {
        if ($monthNumber === null) {
            $monthNumber = (int)Carbon::now('Asia/Jakarta')->format('n');
        }

        return self::BULAN_INDO[$monthNumber] ?? 'November';
    }

    /**
     * Dapatkan direktori target penyimpanan network share:
     * \\192.168.0.14\foto\absen\{Tahun}\{NamaBulan}
     * Otomatis membuat direktori jika belum ada (misal saat berganti bulan Desember).
     */
    public static function getTargetDirectory(?Carbon $date = null): string
    {
        $date = $date ? $date->copy()->setTimezone('Asia/Jakarta') : Carbon::now('Asia/Jakarta');
        $year = $date->format('Y');
        $monthName = self::getBulanIndo((int)$date->format('n'));

        $targetDir = self::BASE_NETWORK_DIR . DIRECTORY_SEPARATOR . $year . DIRECTORY_SEPARATOR . $monthName;

        if (!file_exists($targetDir)) {
            @mkdir($targetDir, 0777, true);
        }

        return $targetDir;
    }

    /**
     * Simpan foto absensi ke direktori jaringan dan cadangan lokal:
     * 1. \\192.168.0.14\foto\absen\{year}\{monthName}\{fileName}
     * 2. public/uploads/{fileName}
     * 
     * @param UploadedFile|string $fileOrBase64 File upload atau Base64 data string
     * @param string $cleanName Nama karyawan yang sudah disanitasi
     * @param string $jenisAbsensi Jenis absensi (MASUK, PULANG, dll.)
     * @param Carbon|null $date Tanggal presensi
     * @return array Metadata foto yang disimpan (fileName, url, path)
     */
    public static function saveAttendancePhoto($fileOrBase64, string $cleanName, string $jenisAbsensi, ?Carbon $date = null): array
    {
        $date = $date ? $date->copy()->setTimezone('Asia/Jakarta') : Carbon::now('Asia/Jakarta');
        $year = $date->format('Y');
        $monthName = self::getBulanIndo((int)$date->format('n'));
        $dateStr = $date->format('dmy'); // DDMMYY

        // Tentukan ekstensi & siapkan konten biner
        $ext = 'jpg';
        $binaryContent = null;

        if ($fileOrBase64 instanceof UploadedFile) {
            $ext = $fileOrBase64->getClientOriginalExtension() ?: 'jpg';
            $binaryContent = file_get_contents($fileOrBase64->getRealPath());
        } elseif (is_string($fileOrBase64) && !empty($fileOrBase64)) {
            if (str_contains($fileOrBase64, 'image/png')) {
                $ext = 'png';
            }
            $commaPos = strpos($fileOrBase64, ',');
            $base64Data = ($commaPos !== false) ? substr($fileOrBase64, $commaPos + 1) : $fileOrBase64;
            $binaryContent = base64_decode($base64Data);
        }

        if (empty($binaryContent)) {
            return [
                'success'   => false,
                'file_name' => '',
                'url'       => '',
            ];
        }

        // Format nama berkas: Nama_JENISABSENSI_DDMMYY.ext
        $fileName = "{$cleanName}_{$jenisAbsensi}_{$dateStr}.{$ext}";

        // 1. Simpan ke network share \\192.168.0.14\foto\absen\{year}\{monthName}
        $targetDir = self::getTargetDirectory($date);
        $networkPath = $targetDir . DIRECTORY_SEPARATOR . $fileName;
        try {
            @file_put_contents($networkPath, $binaryContent);
        } catch (\Throwable $e) {
            // Log jika terjadi kendala akses jaringan sementara
            \Illuminate\Support\Facades\Log::warning('Gagal menyimpan foto ke network share: ' . $e->getMessage());
        }

        // 2. Simpan cadangan ke folder lokal public/uploads
        $localDir = public_path('uploads');
        if (!file_exists($localDir)) {
            @mkdir($localDir, 0755, true);
        }
        $localPath = $localDir . DIRECTORY_SEPARATOR . $fileName;
        try {
            @file_put_contents($localPath, $binaryContent);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal menyimpan cadangan lokal foto: ' . $e->getMessage());
        }

        // Format URL yang dapat diakses browser
        $url = asset("foto-absen/{$year}/{$monthName}/{$fileName}");

        return [
            'success'      => true,
            'file_name'    => $fileName,
            'network_path' => $networkPath,
            'local_path'   => $localPath,
            'url'          => $url,
            'year'         => $year,
            'month'        => $monthName,
        ];
    }

    /**
     * Cari lokasi file fisik foto absensi di network share atau cadangan lokal.
     */
    public static function resolvePhotoPath(string $year, string $month, string $fileName): ?string
    {
        // 1. Cek langsung di network share sesuai path spesifik
        $path = self::BASE_NETWORK_DIR . DIRECTORY_SEPARATOR . $year . DIRECTORY_SEPARATOR . $month . DIRECTORY_SEPARATOR . $fileName;
        if (file_exists($path)) {
            return $path;
        }

        // 2. Cek dengan nama bulan berawalan huruf kapital
        $capitalizedMonth = ucfirst(strtolower($month));
        $pathAlt = self::BASE_NETWORK_DIR . DIRECTORY_SEPARATOR . $year . DIRECTORY_SEPARATOR . $capitalizedMonth . DIRECTORY_SEPARATOR . $fileName;
        if (file_exists($pathAlt)) {
            return $pathAlt;
        }

        // 3. Cari di seluruh subfolder bulan dalam tahun yang sama di network share
        $yearDir = self::BASE_NETWORK_DIR . DIRECTORY_SEPARATOR . $year;
        if (is_dir($yearDir)) {
            $monthDirs = glob($yearDir . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR);
            if ($monthDirs) {
                foreach ($monthDirs as $mDir) {
                    $candidate = $mDir . DIRECTORY_SEPARATOR . $fileName;
                    if (file_exists($candidate)) {
                        return $candidate;
                    }
                }
            }
        }

        // 4. Cek di cadangan lokal public/uploads
        $localPath = public_path('uploads' . DIRECTORY_SEPARATOR . $fileName);
        if (file_exists($localPath)) {
            return $localPath;
        }

        return null;
    }

    /**
     * Sajikan berkas foto absensi sebagai HTTP Binary Response ke browser.
     */
    public static function servePhotoResponse(string $year, string $month, string $fileName): BinaryFileResponse
    {
        $filePath = self::resolvePhotoPath($year, $month, $fileName);

        if (!$filePath || !file_exists($filePath)) {
            abort(404, 'Berkas foto absensi tidak ditemukan.');
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $contentType = match ($ext) {
            'png'   => 'image/png',
            'webp'  => 'image/webp',
            default => 'image/jpeg',
        };

        return response()->file($filePath, [
            'Content-Type'  => $contentType,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
