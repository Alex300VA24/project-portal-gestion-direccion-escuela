<?php

namespace Tests\Unit\GestionHorarios;

use App\Models\User;
use App\Modules\GestionHorarios\Services\AmbitoRecursosCompartidos;
use Tests\TestCase;

final class AmbitoRecursosCompartidosTest extends TestCase
{
    public function test_rechaza_roles_no_administrativos_sin_leer_recursos(): void
    {
        $u = new class extends User
        {
            public function hasAnyRole(...$roles): bool
            {
                return false;
            }
        };
        self::assertNull((new AmbitoRecursosCompartidos)->consultar($u, 7, 1));
    }

    public function test_rechaza_contextos_invalidos_sin_leer_recursos(): void
    {
        self::assertNull((new AmbitoRecursosCompartidos)->consultar(new User, 0, 1));
        self::assertNull((new AmbitoRecursosCompartidos)->consultar(new User, 7, 0));
    }
}
