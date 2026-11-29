<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'nik',
        'name',
        'email',
        'pin',
        'password',
        'role',
        'department',
        'position',
        'phone',
        'office_id',
        'office_name',
        'avatar_url',
        'status_pegawai',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function office()
    {
        return $this->belongsTo(Office::class, 'office_id', 'id');
    }

    public function presensi()
    {
        return $this->hasMany(Presensi::class, 'nik', 'nik');
    }

    public function isStaffIT(): bool
    {
        return $this->role === 'staffIT';
    }

    public function isDirektur(): bool
    {
        return $this->role === 'direktur';
    }

    public function isKaryawan(): bool
    {
        return $this->role === 'karyawan';
    }

    public function isStaffPusimpel(): bool
    {
        return in_array($this->role, ['staffPusimpel', 'staff_pusimpel', 'Staff Pusimpel', 'staffpusimpel']);
    }

    public function isPusimpel(): bool
    {
        return in_array($this->role, ['pusimpel', 'Pusimpel']);
    }

    /**
     * Verifikasi PIN / Password
     * Ketika pengguna/admin/superadmin mengubah PIN, hanya PIN baru (yang tersimpan di kolom pin)
     * yang diakui. PIN lama dan default demo tidak boleh dan tidak dapat digunakan lagi.
     */
    public function verifySecret(?string $secret): bool
    {
        if (empty($secret)) {
            return false;
        }

        $secret = trim($secret);

        // 1. Jika kolom PIN ada isinya, HANYA PIN aktif saat ini yang diakui.
        //    PIN lama atau fallback default tidak berlaku jika berbeda dengan PIN aktif.
        if (!empty($this->pin)) {
            return (string)$this->pin === (string)$secret;
        }

        // 2. Fallback HANYA jika kolom PIN di database kosong (belum pernah diset)
        if (!empty($this->password)) {
            if ((string)$this->password === (string)$secret) {
                return true;
            }

            if (md5($secret) === $this->password) {
                return true;
            }

            try {
                if (Hash::check($secret, $this->password)) {
                    return true;
                }
            } catch (\Throwable $e) {
                // Abaikan jika bukan format bcrypt valid
            }
        }

        return false;
    }

    public function getAvatarUrlAttribute($value): ?string
    {
        if (empty($value)) {
            return null;
        }
        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://') || str_starts_with($value, 'data:')) {
            return $value;
        }
        $trimmed = ltrim($value, '/');
        if (str_starts_with($trimmed, 'tirtafield/')) {
            $trimmed = substr($trimmed, 11);
        }
        return asset($trimmed);
    }

    /**
     * Serialisasi respons terstandarisasi untuk Mobile Flutter & Web
     */
    public function toApiResponse(): array
    {
        $resolvedOfficeName = $this->office?->nama_kantor 
            ?? $this->office_name 
            ?? 'Kantor Pusat Perumda Air Minum Tirta Kepri Tanjung Pinang';

        $cleanPin = !empty($this->pin) && strlen($this->pin) >= 4 ? $this->pin : '123456';

        return [
            'id'          => (string)$this->id,
            'nip'         => (string)$this->nik,
            'nik'         => (string)$this->nik,
            'name'        => (string)$this->name,
            'email'       => !empty($this->email) 
                ? $this->email 
                : strtolower(str_replace(' ', '.', preg_replace('/[^a-zA-Z0-9 ]/', '', $this->name))) . '@tirtafield.co.id',
            'pin'         => $cleanPin,
            'role'        => (string)$this->role,
            'department'  => (string)$this->department,
            'position'    => (string)$this->position,
            'status'      => (string)($this->status_pegawai ?: 'Karyawan Tetap'),
            'phone'       => (string)($this->phone ?: '081234567890'),
            'office_id'   => (string)($this->office_id ?: 'hq'),
            'office_name' => $resolvedOfficeName,
            'avatar_url'  => $this->avatar_url ?: null,
        ];
    }
}
