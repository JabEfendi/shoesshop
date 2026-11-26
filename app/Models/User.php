<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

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

    protected $hidden = ['password', 'remember_token'];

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

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function defaultAddress(): ?Address
    {
        return $this->addresses()->where('is_default', true)->first() ?? $this->addresses()->latest()->first();
    }

    public function sendEmailVerificationNotification(): void
    {
        if (config('shop.require_email_verification', false)) {
            parent::sendEmailVerificationNotification();
        }
    }
}
