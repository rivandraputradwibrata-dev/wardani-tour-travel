<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, MustVerifyEmail;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'profile_photo',
        'role',
        'provider',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    private const LOGIN_ROLES = ['user', 'admin'];

    public function canLogIn(): bool
    {
        return in_array($this->role, self::LOGIN_ROLES, true);
    }

    public function scopeLoginEnabled(Builder $query): Builder
    {
        return $query->whereIn('role', self::LOGIN_ROLES);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * True untuk admin — dipakai untuk akses area admin umum.
     */
    public function isStaff(): bool
    {
        return $this->isAdmin();
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function emailVerifications()
    {
        return $this->hasMany(EmailVerification::class);
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $word) {
            $initials .= strtoupper(mb_substr($word, 0, 1, 'UTF-8'));
        }
        return $initials !== '' ? $initials : '?';
    }
}
