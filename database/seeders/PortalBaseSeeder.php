<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Base académica común que necesitan los módulos para tener datos con los que trabajar:
 * modalidades de ingreso, ambientes, docentes adicionales, estudiantes, secciones del período
 * activo y prerrequisitos del plan.
 *
 * Complementa a CotecuDemoSeeder (que siembra facultad, escuela, plan, cursos, períodos y las
 * cuentas base) y por eso debe correr después de él. Idempotente.
 *
 * Solo desarrollo y pruebas: son personas ficticias (documentos 71000xxx).
 */
class PortalBaseSeeder extends Seeder
{
    public const CLAVE = 'Portal2026!';

    private const MODALIDADES = [
        ['codigo' => 'ORD', 'nombre' => 'Examen ordinario'],
        ['codigo' => 'EXO', 'nombre' => 'Exonerado (primeros puestos)'],
        ['codigo' => 'TRA', 'nombre' => 'Traslado externo'],
    ];

    /** @var list<array{codigo:string,nombre:string,tipo:string,capacidad:int,pabellon:string,piso:int}> */
    private const AMBIENTES = [
        ['codigo' => 'AUL-101', 'nombre' => 'Aula 101', 'tipo' => 'AULA', 'capacidad' => 45, 'pabellon' => 'Pabellón A', 'piso' => 1],
        ['codigo' => 'AUL-102', 'nombre' => 'Aula 102', 'tipo' => 'AULA', 'capacidad' => 45, 'pabellon' => 'Pabellón A', 'piso' => 1],
        ['codigo' => 'AUL-201', 'nombre' => 'Aula 201', 'tipo' => 'AULA', 'capacidad' => 40, 'pabellon' => 'Pabellón A', 'piso' => 2],
        ['codigo' => 'AUL-202', 'nombre' => 'Aula 202', 'tipo' => 'AULA', 'capacidad' => 40, 'pabellon' => 'Pabellón A', 'piso' => 2],
        ['codigo' => 'LAB-01', 'nombre' => 'Laboratorio de Cómputo 1', 'tipo' => 'LAB', 'capacidad' => 30, 'pabellon' => 'Pabellón B', 'piso' => 1],
        ['codigo' => 'LAB-02', 'nombre' => 'Laboratorio de Cómputo 2', 'tipo' => 'LAB', 'capacidad' => 30, 'pabellon' => 'Pabellón B', 'piso' => 1],
    ];

    /** Docentes adicionales a DOC-DEMO y DOC-AJENO (que siembra CotecuDemoSeeder). */
    private const DOCENTES = [
        ['codigo' => 'DOC-003', 'documento' => '70000011', 'nombres' => 'Carlos', 'paterno' => 'Mendoza', 'materno' => 'Rojas', 'grado' => 'Magíster', 'categoria' => 'Asociado'],
        ['codigo' => 'DOC-004', 'documento' => '70000012', 'nombres' => 'Rosa', 'paterno' => 'Vásquez', 'materno' => 'León', 'grado' => 'Doctor', 'categoria' => 'Principal'],
        ['codigo' => 'DOC-005', 'documento' => '70000013', 'nombres' => 'Luis', 'paterno' => 'Paredes', 'materno' => 'Díaz', 'grado' => 'Magíster', 'categoria' => 'Auxiliar'],
    ];

    /** El primero es el Alumno Demo (persona 70000004, que sembró CotecuDemoSeeder). */
    private const ESTUDIANTES = [
        ['codigo' => '2026010001', 'documento' => '70000004', 'nombres' => 'Alumno', 'paterno' => 'Demo', 'materno' => null, 'sexo' => 'M'],
        ['codigo' => '2026010002', 'documento' => '71000002', 'nombres' => 'Valeria', 'paterno' => 'Quispe', 'materno' => 'Alva', 'sexo' => 'F'],
        ['codigo' => '2026010003', 'documento' => '71000003', 'nombres' => 'Diego', 'paterno' => 'Castillo', 'materno' => 'Neyra', 'sexo' => 'M'],
        ['codigo' => '2026010004', 'documento' => '71000004', 'nombres' => 'Camila', 'paterno' => 'Rojas', 'materno' => 'Tello', 'sexo' => 'F'],
        ['codigo' => '2026010005', 'documento' => '71000005', 'nombres' => 'Jesús', 'paterno' => 'Alcántara', 'materno' => 'Lozano', 'sexo' => 'M'],
        ['codigo' => '2026010006', 'documento' => '71000006', 'nombres' => 'Andrea', 'paterno' => 'Vega', 'materno' => 'Salazar', 'sexo' => 'F'],
        ['codigo' => '2026010007', 'documento' => '71000007', 'nombres' => 'Mateo', 'paterno' => 'Gil', 'materno' => 'Cabrera', 'sexo' => 'M'],
        ['codigo' => '2026010008', 'documento' => '71000008', 'nombres' => 'Lucía', 'paterno' => 'Mejía', 'materno' => 'Ramos', 'sexo' => 'F'],
        ['codigo' => '2026010009', 'documento' => '71000009', 'nombres' => 'Sebastián', 'paterno' => 'Pinedo', 'materno' => 'Cruz', 'sexo' => 'M'],
        ['codigo' => '2026010010', 'documento' => '71000010', 'nombres' => 'Fiorella', 'paterno' => 'Zavaleta', 'materno' => 'Ríos', 'sexo' => 'F'],
        ['codigo' => '2026010011', 'documento' => '71000011', 'nombres' => 'Renzo', 'paterno' => 'Bazán', 'materno' => 'Chávez', 'sexo' => 'M'],
        ['codigo' => '2026010012', 'documento' => '71000012', 'nombres' => 'Milagros', 'paterno' => 'Sánchez', 'materno' => 'Paz', 'sexo' => 'F'],
    ];

    /** Secciones del período activo que complementan las de CotecuDemoSeeder: [curso, docente]. */
    private const SECCIONES_2026_II = [
        ['MAT-102', 'DOC-003'], ['INF-103', 'DOC-004'], ['MAT-201', 'DOC-003'],
        ['INF-202', 'DOC-005'], ['MAT-202', 'DOC-004'], ['INF-304', 'DOC-005'],
    ];

    /** Secciones de 2026-I (período cerrado) que dan historia a las matrículas: [curso, docente]. */
    private const SECCIONES_2026_I = [
        ['MAT-101', 'DOC-AJENO'], ['INF-102', 'DOC-DEMO'], ['INF-103', 'DOC-004'], ['MAT-102', 'DOC-003'],
    ];

    /** Prerrequisitos del plan 2020: [curso, requisito]. */
    private const PRERREQUISITOS = [
        ['INF-201', 'INF-101'], ['INF-202', 'INF-101'], ['MAT-201', 'MAT-101'], ['MAT-202', 'MAT-101'],
        ['INF-301', 'INF-201'], ['INF-302', 'INF-203'], ['INF-304', 'INF-202'], ['INF-401', 'INF-301'], ['INF-402', 'INF-302'],
    ];

    public function run(): void
    {
        $plan = DB::table('core.plan_estudios')->where('codigo', 'PLAN-INF-2020')->first(['id_plan', 'id_escuela']);
        $departamento = DB::table('core.departamento_academico')->where('codigo', 'DA-INF')->value('id_departamento');
        if ($plan === null || $departamento === null) {
            throw new RuntimeException('Falta el catálogo académico base. Ejecuta antes CotecuDemoSeeder (o PortalSeeder).');
        }

        $this->restaurarPeriodos();

        foreach (self::MODALIDADES as $modalidad) {
            DB::table('core.modalidad_ingreso')->updateOrInsert(['codigo' => $modalidad['codigo']], ['nombre' => $modalidad['nombre'], 'activo' => true]);
        }

        foreach (self::AMBIENTES as $ambiente) {
            DB::table('core.ambiente')->updateOrInsert(['codigo' => $ambiente['codigo']], $ambiente + ['estado' => 'Activo']);
        }

        foreach (self::DOCENTES as $docente) {
            $persona = $this->persona($docente['documento'], $docente['nombres'], $docente['paterno'], $docente['materno'], 'M');
            DB::table('core.docente')->updateOrInsert(['codigo_docente' => $docente['codigo']], [
                'id_persona' => $persona,
                'id_departamento' => $departamento,
                'categoria' => $docente['categoria'],
                'condicion' => 'Ordinario',
                'dedicacion' => 'Tiempo completo',
                'grado_academico' => $docente['grado'],
                'horas_maximas' => 20,
                'estado' => 'Activo',
            ]);
        }
        DB::table('core.docente')->whereIn('codigo_docente', ['DOC-DEMO', 'DOC-AJENO'])->whereNull('horas_maximas')->update([
            'categoria' => 'Asociado', 'condicion' => 'Ordinario', 'dedicacion' => 'Tiempo completo', 'horas_maximas' => 20,
        ]);

        $ingreso = DB::table('core.periodo_academico')->where('codigo', '2026-I')->value('id_periodo');
        $modalidad = DB::table('core.modalidad_ingreso')->where('codigo', 'ORD')->value('id_modalidad');
        foreach (self::ESTUDIANTES as $estudiante) {
            $persona = $this->persona($estudiante['documento'], $estudiante['nombres'], $estudiante['paterno'], $estudiante['materno'], $estudiante['sexo']);
            DB::table('core.estudiante')->updateOrInsert(['codigo_universitario' => $estudiante['codigo']], [
                'id_persona' => $persona,
                'id_escuela' => $plan->id_escuela,
                'id_plan' => $plan->id_plan,
                'id_periodo_ingreso' => $ingreso,
                'id_modalidad_ingreso' => $modalidad,
                'estado' => 'Activo',
            ]);
        }

        $periodo = DB::table('core.periodo_academico')->where('codigo', '2026-II')->value('id_periodo');
        foreach (self::SECCIONES_2026_II as [$curso, $docente]) {
            DB::table('core.seccion')->updateOrInsert(
                ['id_periodo' => $periodo, 'id_curso_plan' => $this->cursoPlan($plan->id_plan, $curso), 'codigo' => 'A'],
                ['id_docente_responsable' => DB::table('core.docente')->where('codigo_docente', $docente)->value('id_docente'), 'estado' => 'Activo'],
            );
        }
        foreach (self::SECCIONES_2026_I as [$curso, $docente]) {
            DB::table('core.seccion')->updateOrInsert(
                ['id_periodo' => $ingreso, 'id_curso_plan' => $this->cursoPlan($plan->id_plan, $curso), 'codigo' => 'A'],
                ['id_docente_responsable' => DB::table('core.docente')->where('codigo_docente', $docente)->value('id_docente'), 'estado' => 'Cerrado'],
            );
        }
        DB::table('core.seccion')->whereNull('capacidad')->update(['capacidad' => 40]);

        foreach (self::PRERREQUISITOS as [$curso, $requisito]) {
            DB::table('core.curso_prerequisito')->updateOrInsert([
                'id_curso_plan' => $this->cursoPlan($plan->id_plan, $curso),
                'id_curso_plan_requisito' => $this->cursoPlan($plan->id_plan, $requisito),
            ]);
        }

        $this->vincularCuentasBase();
        $this->cuentaDeComite();

        $this->command?->info('Base académica lista: 6 ambientes, 5 docentes, 12 estudiantes, secciones de 2026-II y prerrequisitos del plan 2020.');
    }

    /**
     * Los seeders de Tesis y Prácticas reescriben el estado y las fechas de 2026-II (por ejemplo, lo dejan
     * «En curso»), pero COTECU y Seguimiento al Estudiante buscan el período con estado «Activo». Se
     * restablecen aquí los valores de CotecuDemoSeeder.
     */
    private function restaurarPeriodos(): void
    {
        $periodos = [
            '2026-I' => ['2026-04-13', '2026-08-08', 'Cerrado'],
            '2026-II' => ['2026-08-24', '2026-12-19', 'Activo'],
            '2027-I' => ['2027-03-15', '2027-07-10', 'Próximo'],
        ];
        foreach ($periodos as $codigo => [$inicio, $fin, $estado]) {
            DB::table('core.periodo_academico')->where('codigo', $codigo)->update(['fecha_inicio' => $inicio, 'fecha_fin' => $fin, 'estado' => $estado]);
        }
    }

    /**
     * Fija la identidad institucional de las cuatro cuentas base: director, secretaria, profesor y alumno
     * apuntan a las personas 70000001 a 70000004. Otros seeders de demostración (por ejemplo el de Tesis)
     * reasignan esas cuentas a personas propias; este paso corre después de ellos y deja una sola
     * identidad, la que usan Pre Matrícula, Matrículas, Horarios y Seguimiento al Estudiante.
     */
    private function vincularCuentasBase(): void
    {
        $cuentas = [
            'director@portal.local' => '70000001', 'secretaria@portal.local' => '70000002',
            'profesor@portal.local' => '70000003', 'alumno@portal.local' => '70000004',
        ];
        foreach ($cuentas as $correo => $documento) {
            $persona = DB::table('core.persona')->where('tipo_documento', 'DNI')->where('numero_documento', $documento)->value('id_persona');
            DB::table('seguridad.usuario')->where('correo_institucional', $correo)->update(['id_persona' => $persona]);
        }
    }

    /** Cuenta del comité de calidad (rol que usa Calidad), vinculada a una persona institucional. */
    private function cuentaDeComite(): void
    {
        $persona = $this->persona('70000007', 'Comité', 'de Calidad', null, 'M');
        $usuario = User::updateOrCreate(['email' => 'comite@portal.local'], [
            'name' => 'Comité de Calidad',
            'email_verified_at' => now(),
            'password' => Hash::make(self::CLAVE),
        ]);
        $usuario->syncRoles(['comite_calidad']);
        DB::table('seguridad.usuario')->updateOrInsert(['correo_institucional' => 'comite@portal.local'], [
            'id_persona' => $persona,
            'contrasena_hash' => $usuario->password,
            'estado' => 'Activo',
            'debe_cambiar_contrasena' => false,
        ]);
    }

    private function persona(string $documento, string $nombres, string $paterno, ?string $materno, string $sexo): int
    {
        DB::table('core.persona')->updateOrInsert(
            ['tipo_documento' => 'DNI', 'numero_documento' => $documento],
            ['nombres' => $nombres, 'apellido_paterno' => $paterno, 'apellido_materno' => $materno, 'sexo' => $sexo],
        );

        return (int) DB::table('core.persona')->where('tipo_documento', 'DNI')->where('numero_documento', $documento)->value('id_persona');
    }

    private function cursoPlan(int $plan, string $codigoCurso): int
    {
        $id = DB::table('core.curso_plan as cp')->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')
            ->where('cp.id_plan', $plan)->where('c.codigo', $codigoCurso)->value('cp.id_curso_plan');

        return (int) ($id ?? throw new RuntimeException("El curso {$codigoCurso} no está en el plan."));
    }
}
