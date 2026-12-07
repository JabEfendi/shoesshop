<?php

/**
 * app/Models/User.php
 * Akun pengguna/pelanggan: kredensial, kontak, data tubuh & kaki untuk
 * rekomendasi ukuran, penanda admin, serta relasi ke order dan alamat.
 */

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Model pengguna yang juga dipakai untuk autentikasi & verifikasi email.
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    /**
     * Kolom profil yang boleh diisi massal, mencakup identitas, kontak,
     * dan pengukuran kaki/ukuran sepatu untuk fit personalisasi.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'birth_date',
        'gender',
        'height_cm',
        'weight_kg',
        'foot_length_left_cm',
        'foot_length_right_cm',
        'foot_width_left_cm',
        'foot_width_right_cm',
        'shoe_size_eu',
        'foot_arch',
        'foot_notes',
    ];

    /**
     * Kolom yang disembunyikan saat serialisasi agar tidak pernah bocor.
     *
     * @var list<string>
     */
    protected $hidden = ['password', 'remember_token'];

    /**
     * Cast: password otomatis di-hash, tanggal & pengukuran ke tipe asli,
     * dan is_admin jadi boolean.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'birth_date' => 'date:Y-m-d',
            'height_cm' => 'float',
            'weight_kg' => 'float',
            'foot_length_left_cm' => 'float',
            'foot_length_right_cm' => 'float',
            'foot_width_left_cm' => 'float',
            'foot_width_right_cm' => 'float',
            'shoe_size_eu' => 'float',
        ];
    }

    /**
     * Relasi: user punya banyak order.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Relasi: user punya banyak alamat tersimpan.
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    /**
     * Ambil alamat default untuk checkout; bila belum ditandai default,
     * pakai alamat yang paling baru dibuat.
     */
    public function defaultAddress(): ?Address
    {
        return $this->addresses()->where('is_default', true)->first() ?? $this->addresses()->latest()->first();
    }

    /**
     * Kirim email verifikasi hanya jika fitur verifikasi diaktifkan di
     * config, agar alur checkout tidak terhambat secara default.
     */
    public function sendEmailVerificationNotification(): void
    {
        if (config('shop.require_email_verification', false)) {
            parent::sendEmailVerificationNotification();
        }
    }
}
