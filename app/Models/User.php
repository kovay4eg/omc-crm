<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laragear\TwoFactor\Contracts\TwoFactorAuthenticatable;
use Laragear\TwoFactor\TwoFactorAuthentication;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser, TwoFactorAuthenticatable
{
    use HasApiTokens, HasFactory, Notifiable, TwoFactorAuthentication;

    public const GENDER_OPTIONS = [
        'unspecified' => 'Не вказувати',
        'female' => 'Жіночий',
        'male' => 'Чоловічий',
        'other' => 'Інший',
    ];

    /**
     * Масове заповнення
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'gender',
    ];

    /**
     * Приховані поля
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google_token',
        'google_refresh_token',
        'gender',
    ];

    /**
     * Касти
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'google_token' => 'encrypted',
            'google_refresh_token' => 'encrypted',
            'google_token_expires_at' => 'datetime',
        ];
    }

    public function hasGoogleConnection(): bool
    {
        return filled($this->google_refresh_token);
    }

    /**
     * РОЛІ
     */
    public function isAdmin(): bool
    {
        return $this->getActiveRole() === 'admin';
    }

    public function isAdminPro(): bool
    {
        return $this->getActiveRole() === 'admin' && AdminProAssignment::currentUserId() === $this->getKey();
    }

    public function adminProMailAccess(): HasOne
    {
        return $this->hasOne(AdminProMailAccess::class);
    }

    public function canAccessAdminProMail(): bool
    {
        return $this->isAdminPro() || $this->adminProMailAccess()->exists();
    }

    public function isEditor(): bool
    {
        return $this->getActiveRole() === 'editor';
    }

    public function isContent(): bool
    {
        return $this->getActiveRole() === 'content';
    }

    /**
     * АКТИВНА РОЛЬ (з урахуванням preview)
     */
    public function getActiveRole(): string
    {
        // якщо адмін і включений режим перегляду
        if ($this->role === 'admin' && session()->has('preview_role')) {
            return session('preview_role');
        }

        return $this->role ?? 'user';
    }

    /**
     * ДОСТУП ДО FILAMENT
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return in_array($this->role, ['admin', 'editor', 'content']);
    }
}
