<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'preferred_language', 'password', 'plan_id', 'is_active', 'avatar_url'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAvatar
{
    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            return (bool) $this->is_active && $this->hasAnyRole(['super_admin', 'admin']);
        }

        if ($panel->getId() === 'member') {
            if ($this->hasAnyRole(['subscribed', 'super_admin', 'admin'])) {
                return true;
            }

            if ($this->roles()->count() === 0) {
                $role = Role::firstOrCreate(['name' => 'subscribed', 'guard_name' => 'web']);
                $this->assignRole($role);

                return true;
            }

            return false;
        }

        return false;
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->avatar_url ? Storage::url($this->avatar_url) : null;
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, \Jeffgreco13\FilamentBreezy\Traits\TwoFactorAuthenticatable, \Laravel\Sanctum\HasApiTokens, Notifiable, SoftDeletes;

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
            'is_active' => 'boolean',
        ];
    }
}
