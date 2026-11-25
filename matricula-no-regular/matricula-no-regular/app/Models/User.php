<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const DIRECTOR = 'director';

    public const SECRETARIA = 'secretaria';

    public const PROFESOR = 'profesor';

    public const ALUMNO = 'alumno';

    public const ROLES = [
        self::DIRECTOR => 'Director de Escuela',
        self::SECRETARIA => 'Secretaría',
        self::PROFESOR => 'Profesor',
        self::ALUMNO => 'Alumno',
    ];

    /** Ruta del panel de cada rol. */
    public const HOME = [
        self::DIRECTOR => 'inicio',
        self::SECRETARIA => 'secretaria.dashboard',
        self::PROFESOR => 'profesor.dashboard',
        self::ALUMNO => 'alumno.dashboard',
    ];

    // `role` y `active` NO son asignables en masa: solo se fijan desde seeders/administración.
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    public function notas(): HasMany
    {
        return $this->hasMany(Nota::class);
    }

    /** Nombres de los cursos que revisa este profesor. */
    public function cursosAsignados(): array
    {
        return CursoProfesor::where('user_id', $this->id)->orderBy('curso')->pluck('curso')->all();
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst((string) $this->role);
    }

    public function homeRoute(): string
    {
        return self::HOME[$this->role] ?? 'login';
    }
}
