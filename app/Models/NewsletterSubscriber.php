<?php

/**
 * app/Models/NewsletterSubscriber.php
 * Menyimpan pendaftar newsletter: email, sumber pendaftaran, metadata
 * request, dan waktu konfirmasi email.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Model pendaftar newsletter beserta status konfirmasinya.
 */
class NewsletterSubscriber extends Model
{
    use HasFactory;

    /**
     * Kolom yang boleh diisi massal saat mendaftarkan email.
     *
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'source',
        'ip_address',
        'user_agent',
        'confirmed_at',
    ];

    /**
     * Cast: waktu konfirmasi email dibaca sebagai datetime.
     */
    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
        ];
    }
}
