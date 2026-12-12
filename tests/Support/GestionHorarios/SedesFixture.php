<?php

namespace Tests\Support\GestionHorarios;

use App\Models\User;
use App\Modules\GestionHorarios\Services\ContextoAcademicoHorarios;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** Datos controlados de pruebas; nunca se ejecuta desde las rutas del portal. */
final class SedesFixture
{
    public static function crear(): array
    {
        if (! str_starts_with((string) DB::connection()->getDatabaseName(), 'horarios_sedes_test_')) {
            throw new \RuntimeException('Use una base nueva con prefijo horarios_sedes_test_.');
        }
        $tag = substr((string) Str::uuid(), 0, 8);
        $permiso = Permission::findOrCreate('gestion-horarios.view', 'web');
        $usuarios = [];
        foreach (['secretaria', 'director_escuela', 'profesor', 'alumno'] as $rol) {
            $r = Role::findOrCreate($rol, 'web');
            if (in_array($rol, ['secretaria', 'director_escuela'], true)) {
                $r->givePermissionTo($permiso);
            }
            $u = User::create(['name' => 'Prueba sedes '.$rol, 'email' => $rol.'.'.$tag.'@sedes.test', 'password' => Hash::make('Sedes.Prueba2026!')]);
            $u->forceFill(['email_verified_at' => now()])->save();
            $u->assignRole($r);
            $usuarios[$rol] = $u;
        }
        $facultad = DB::table('core.facultad')->insertGetId(['codigo' => 'SF-'.$tag, 'nombre' => 'Facultad de prueba '.$tag], 'id_facultad');
        $contexto = ContextoAcademicoHorarios::escuelas();
        $escuela = count($contexto) === 1 ? $contexto[0] : DB::table('core.escuela_profesional')->insertGetId(['id_facultad' => $facultad, 'codigo' => 'SE-'.$tag, 'nombre' => 'Escuela de Ingeniería Informática de prueba', 'estado' => 'ACTIVO'], 'id_escuela');
        $departamento = DB::table('core.departamento_academico')->insertGetId(['id_facultad' => $facultad, 'codigo' => 'SD-'.$tag, 'nombre' => 'Departamento de prueba '.$tag], 'id_departamento');
        $persona = DB::table('core.persona')->insertGetId(['tipo_documento' => 'PRUEBA', 'numero_documento' => $tag, 'nombres' => 'Docente', 'apellido_paterno' => 'Prueba Sedes '.$tag], 'id_persona');
        $docente = DB::table('core.docente')->insertGetId(['id_persona' => $persona, 'codigo_docente' => 'DOC-'.$tag, 'id_departamento' => $departamento, 'estado' => 'ACTIVO', 'horas_maximas' => 40], 'id_docente');
        DB::table('seguridad.usuario')->insert(['correo_institucional' => $usuarios['profesor']->email, 'contrasena_hash' => $usuarios['profesor']->password, 'id_persona' => $persona, 'estado' => 'ACTIVO']);
        $plan = DB::table('core.plan_estudios')->insertGetId(['id_escuela' => $escuela, 'codigo' => 'SP-'.$tag, 'nombre' => 'Plan de prueba '.$tag, 'version' => $tag, 'anio_aprobacion' => 2026, 'fecha_vigencia_inicio' => '2026-01-01', 'estado' => 'ACTIVO'], 'id_plan');
        $area = DB::table('core.area_formacion')->insertGetId(['codigo' => 'SA-'.$tag, 'nombre' => 'Área de prueba '.$tag], 'id_area');
        $periodos = [];
        foreach ([1, 2] as $n) {
            $periodos[] = DB::table('core.periodo_academico')->insertGetId(['codigo' => 'PRUEBA-'.$tag.'-'.$n, 'fecha_inicio' => '2026-01-01', 'fecha_fin' => '2026-12-31', 'estado' => 'ACTIVO', 'anio' => 2026, 'tipo' => $tag.'-'.$n, 'numero_semanas' => 16], 'id_periodo');
        }
        $bloques = [];
        foreach ($periodos as $periodo) {
            foreach (array_merge(range(7, 12), range(14, 19)) as $h) {
                $bloques[$periodo][$h] = DB::table('gestion_horarios.bloque_horario')->insertGetId(['id_periodo' => $periodo, 'nombre' => $h.':00', 'hora_inicio' => sprintf('%02d:00', $h), 'hora_fin' => sprintf('%02d:00', $h + 1)], 'id_bloque');
            }
        }
        $secciones = $actividades = [];
        foreach (['TRUJILLO', 'VALLE_JEQUETEPEQUE'] as $n => $sede) {
            $curso = DB::table('core.curso')->insertGetId(['codigo' => 'SC-'.$tag.'-'.$n, 'nombre' => 'Curso de prueba '.$sede, 'creditos' => 2, 'horas_teoria' => 2, 'estado' => 'ACTIVO'], 'id_curso');
            $cp = DB::table('core.curso_plan')->insertGetId(['id_plan' => $plan, 'id_curso' => $curso, 'ciclo' => 2, 'tipo' => 'OBLIGATORIO', 'id_area' => $area], 'id_curso_plan');
            $seccion = DB::table('core.seccion')->insertGetId(['id_periodo' => $periodos[0], 'id_curso_plan' => $cp, 'codigo' => 'A', 'capacidad' => 20, 'estado' => 'ACTIVA'], 'id_seccion');
            DB::table('gestion_horarios.seccion_sede')->insert(['id_seccion' => $seccion, 'sede' => $sede, 'poblacion_estimada' => 12]);
            $actividad = DB::table('gestion_horarios.actividad_academica')->insertGetId(['id_seccion' => $seccion, 'tipo_actividad' => 'TEORIA', 'dia_semana' => 'LUNES', 'hora_inicio' => '07:00', 'hora_fin' => '09:00', 'minutos_sesion' => 120], 'id_actividad');
            DB::table('gestion_horarios.asignacion_docente')->insert(['id_actividad' => $actividad, 'id_docente' => $docente, 'estado' => 'CONFIRMADA']);
            $oferta = DB::table('gestion_horarios.oferta_curso')->insertGetId(['id_periodo' => $periodos[0], 'id_curso_plan' => $cp, 'tipo_oferta' => 'REGULAR', 'estado' => 'OFERTADA'], 'id_oferta');
            DB::table('gestion_horarios.oferta_seccion')->insert(['id_oferta' => $oferta, 'id_seccion' => $seccion, 'estado' => 'VIGENTE', 'registrada_por' => $usuarios['secretaria']->getKey()]);
            $ambiente = DB::table('core.ambiente')->insertGetId(['codigo' => 'SR-'.$tag.'-'.$n, 'nombre' => 'Aula de prueba '.$sede, 'tipo' => 'AULA', 'capacidad' => 20, 'estado' => 'ACTIVO'], 'id_ambiente');
            DB::table('gestion_horarios.ambiente_sede')->insert(['id_ambiente' => $ambiente, 'sede' => $sede]);
            $secciones[$sede] = $seccion;
            $actividades[$sede] = $actividad;
        }

        return compact('usuarios', 'docente', 'periodos', 'bloques', 'secciones', 'actividades', 'plan');
    }
}
