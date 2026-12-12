<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\Portal\PortalAccessService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable {
        checkPermissionTo as private permisoDelPortal;
    }

    public function checkPermissionTo($permission, ?string $guardName = null): bool
    {
        if (! $this->permisoDelPortal($permission, $guardName)) {
            return false;
        }
        if (! is_string($permission) || ! str_starts_with($permission, 'seguimiento-estudiante.')
            || ! request()->hasSession() || $this->hasDirectPermission($permission)) {
            return true;
        }

        $activo = app(PortalAccessService::class)->activeRole($this, session('portal.active_role'));

        return $this->roles->firstWhere('name', $activo)?->checkPermissionTo($permission, $guardName) ?? false;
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
