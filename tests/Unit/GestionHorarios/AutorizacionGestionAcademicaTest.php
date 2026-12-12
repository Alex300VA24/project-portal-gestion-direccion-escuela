<?php

namespace Tests\Unit\GestionHorarios;

use App\Models\User;
use App\Modules\GestionHorarios\Services\AutorizacionGestionAcademica;
use Tests\TestCase;

final class AutorizacionGestionAcademicaTest extends TestCase
{
    public function test_el_rol_administrativo_del_portal_no_necesita_otro_proveedor(): void
    {
        $u = new class extends User
        {
            public function hasAnyRole(...$roles): bool
            {
                return true;
            }

            public function can($abilities, $arguments = []): bool
            {
                throw new \LogicException('No duplicar permisos del portal.');
            }
        };
        self::assertTrue((new AutorizacionGestionAcademica)->permite($u));
    }

    public function test_los_roles_no_administrativos_no_pueden_escribir(): void
    {
        $u = new class extends User
        {
            public function hasAnyRole(...$roles): bool
            {
                return false;
            }
        };
        self::assertFalse((new AutorizacionGestionAcademica)->permite($u));
    }
}
