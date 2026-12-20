<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Roles are admin-panel roles managed in Shield: any role lets a user into /admin and its
     * policies decide what they see there. End users of the future non-admin pages get no role.
     * super_admin bypasses every policy through Shield's Gate::before (define_via_gate).
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->roles()->exists();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(config('filament-shield.super_admin.name'));
    }

    /**
     * Only a super admin may edit or delete a super admin, or hand out that role: otherwise any role
     * allowed to edit users could promote itself to full access.
     */
    public function canManage(self $other): bool
    {
        return $this->isSuperAdmin() || ! $other->isSuperAdmin();
    }

    /** Whether this is the signed-in user: used to stop people deleting themselves or editing their own roles. */
    public function isCurrentUser(): bool
    {
        return $this->is(auth()->user());
    }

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
}
