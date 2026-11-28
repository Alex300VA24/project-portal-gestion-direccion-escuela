<?php

namespace Database\Seeders;

use App\Modules\Bienestar\Database\Seeders\BienestarSeeder;
use App\Modules\Calidad\Database\Seeders\CalidadCatalogSeeder;
use App\Modules\Calidad\Database\Seeders\CalidadDemoSeeder;
use App\Modules\Calidad\Database\Seeders\CalidadPermissionSeeder;
use App\Modules\GestionHorarios\Database\Seeders\GestionHorariosSeeder;
use App\Modules\GestionMatriculas\Database\Seeders\GestionMatriculasSeeder;
use App\Modules\GestionPracticas\Database\Seeders\GestionPracticasCuentasBaseSeeder;
use App\Modules\GestionPracticas\Database\Seeders\GestionPracticasDemoSeeder;
use App\Modules\InvestigacionFormativa\Database\Seeders\InvestigacionCuentasBaseSeeder;
use App\Modules\InvestigacionFormativa\Database\Seeders\InvestigacionPermisosSeeder;
use App\Modules\PreMatricula\Database\Seeders\PreMatriculaSeeder;
use App\Modules\SeguimientoEgresado\Database\Seeders\SeguimientoEgresadoSeeder;
use App\Modules\SeguimientoEstudiante\Database\Seeders\SeguimientoEstudianteSeeder;
use App\Modules\TesisProyectoTesis\Database\Seeders\TesisDatabaseSeeder;
use Illuminate\Database\Seeder;

/**
 * Deja el portal listo para usarse: roles, cuentas, base académica y los datos de cada módulo.
 *
 *   php artisan db:seed --class=PortalSeeder --force
 *
 * Solo desarrollo y pruebas: son datos y cuentas ficticias (contraseña Portal2026!). Es idempotente
 * y se puede repetir. El orden importa: primero los roles y la base académica compartida, después
 * cada módulo, que solo lee esa base y siembra lo suyo.
 *
 * Investigación Formativa solo recibe sus permisos: su InvestigacionDemoSeeder exige una base
 * desechable (_test_demo_) y variables de entorno, así que se ejecuta aparte (ver
 * docs/investigacion-formativa/).
 */
class PortalSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // Roles y cuentas base, y el catálogo académico de COTECU.
            DatabaseSeeder::class,
            CotecuPermissionsSeeder::class,
            CotecuDemoSeeder::class,

            // Módulos que ya traían sus seeders. Los de Tesis y Prácticas crean sus propias personas y
            // reasignan las cuentas base, por eso corren antes de fijar la identidad común.
            CalidadPermissionSeeder::class,
            CalidadCatalogSeeder::class,
            GestionPracticasDemoSeeder::class,
            InvestigacionPermisosSeeder::class,
            TesisDatabaseSeeder::class,
            SeguimientoEgresadoSeeder::class,

            // Base académica común (fija la identidad de las cuentas base) y módulos que la consumen.
            PortalBaseSeeder::class,
            CalidadDemoSeeder::class,
            InvestigacionCuentasBaseSeeder::class,
            GestionPracticasCuentasBaseSeeder::class,
            SeguimientoEstudianteSeeder::class,
            PreMatriculaSeeder::class,
            GestionMatriculasSeeder::class,
            GestionHorariosSeeder::class,
            BienestarSeeder::class,
        ]);
    }
}
