<?php

namespace App\Modules\Bienestar\Database\Seeders;

use App\Models\User;
use App\Modules\Bienestar\Services\RiesgoAcademicoService;
use App\Modules\Bienestar\Support\BienestarPermissions;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos, catálogos y datos de demostración de Bienestar. Idempotente.
 *
 *   php artisan db:seed --class="App\Modules\Bienestar\Database\Seeders\BienestarSeeder"
 *
 * Requiere la base académica (PortalBaseSeeder). Los catálogos (especialidades, tipos de caso y de
 * condición, beneficios y deportes) son necesarios para operar el módulo; lo demás es demostración:
 * tres especialistas con su horario, perfiles socioeconómicos, solicitudes de apoyo y casos con
 * citas, derivaciones e historial de estados.
 */
final class BienestarSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    private const PERMISOS = [
        'director_escuela' => ['bienestar.view'],
        'alumno' => ['bienestar.view'],
    ];

    /** Rol del personal de Bienestar; las cuentas de los especialistas lo reciben. */
    private const ROL_PERSONAL = BienestarPermissions::ROL_BIENESTAR;

    private const ESPECIALIDADES = ['Psicología', 'Trabajo social', 'Medicina general', 'Nutrición'];

    private const TIPOS_CASO = [
        ['Psicológico', 'Apoyo emocional, ansiedad, estrés académico y orientación personal.'],
        ['Social', 'Situaciones familiares, económicas o de vivienda que afectan los estudios.'],
        ['Salud', 'Atención médica básica, prevención y derivación a centros de salud.'],
        ['Nutricional', 'Evaluación y orientación alimentaria.'],
    ];

    private const TIPOS_CONDICION = [
        ['Discapacidad', 'Estudiante con discapacidad registrada en CONADIS.'],
        ['Trabajador', 'Estudiante que trabaja y estudia.'],
        ['Madre o padre de familia', 'Estudiante con hijos a su cargo.'],
        ['Procedente de provincia', 'Estudiante que vive fuera de su lugar de origen.'],
    ];

    private const BENEFICIOS = [
        ['Beca de alimentación', 'Acceso al comedor universitario sin costo.'],
        ['Beca de movilidad', 'Subvención mensual de transporte.'],
        ['Apoyo de materiales', 'Entrega de materiales de estudio y de laboratorio.'],
        ['Exoneración de pensión', 'Exoneración parcial de derechos académicos.'],
    ];

    private const DEPORTES = ['Fútbol', 'Vóley', 'Básquet', 'Ajedrez', 'Atletismo'];

    /** correo => [documento, nombres, paterno, materno, especialidad, registro profesional] */
    private const ESPECIALISTAS = [
        'psicologia.bienestar@portal.local' => ['72000001', 'Elena', 'Paredes', 'Villanueva', 'Psicología', 'CPsP 18452'],
        'trabajo.social@portal.local' => ['72000002', 'Marco', 'Linares', 'Cueva', 'Trabajo social', 'CTSP 07231'],
        'medicina.bienestar@portal.local' => ['72000003', 'Julia', 'Arana', 'Cortez', 'Medicina general', 'CMP 056719'],
    ];

    public function run(): void
    {
        if (! DB::table('core.estudiante')->where('codigo_universitario', '2026010001')->exists()) {
            throw new RuntimeException('Falta la base académica. Ejecuta antes PortalBaseSeeder (o PortalSeeder).');
        }

        $this->permisos();
        $this->catalogos();
        $this->especialistas();
        $this->estudiantes();
        $this->solicitudes();
        $this->casos();
        $alertas = $this->alertas();

        $this->command?->info("Bienestar: permisos, catálogos, 3 especialistas con cuenta y horario, perfiles socioeconómicos, trámites con requisitos, solicitudes en todos sus estados, {$alertas} alertas de riesgo detectadas en la matrícula de 2026-II y 4 casos con citas y derivaciones.");
    }

    private function permisos(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (BienestarPermissions::ALL as $permiso) {
            Permission::findOrCreate($permiso, 'web');
        }
        foreach (BienestarPermissions::ROLE_PERMISSIONS as $rol => $permisos) {
            Role::findOrCreate($rol, 'web')->givePermissionTo($permisos);
        }
        foreach (self::PERMISOS as $rol => $permisos) {
            foreach ($permisos as $permiso) {
                Permission::findOrCreate($permiso, 'web');
            }
            Role::findOrCreate($rol, 'web')->givePermissionTo($permisos);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function catalogos(): void
    {
        foreach (self::ESPECIALIDADES as $nombre) {
            DB::table('bienestar.especialidad')->updateOrInsert(['nombre' => $nombre]);
        }
        foreach (self::TIPOS_CASO as [$nombre, $descripcion]) {
            DB::table('bienestar.tipo_caso')->updateOrInsert(['nombre' => $nombre], ['descripcion' => $descripcion]);
        }
        foreach (self::TIPOS_CONDICION as [$nombre, $descripcion]) {
            DB::table('bienestar.tipo_condicion')->updateOrInsert(['nombre' => $nombre], ['descripcion' => $descripcion]);
        }
        foreach (self::BENEFICIOS as [$nombre, $descripcion]) {
            DB::table('bienestar.beneficio')->updateOrInsert(['nombre' => $nombre], ['descripcion' => $descripcion, 'activo' => true]);
        }
        foreach (self::DEPORTES as $nombre) {
            DB::table('bienestar.deporte')->updateOrInsert(['nombre' => $nombre]);
        }
    }

    /** Cada especialista es una persona con identidad en seguridad.usuario y atiende de lunes a viernes. */
    private function especialistas(): void
    {
        foreach (self::ESPECIALISTAS as $correo => [$documento, $nombres, $paterno, $materno, $especialidad, $registro]) {
            DB::table('core.persona')->updateOrInsert(
                ['tipo_documento' => 'DNI', 'numero_documento' => $documento],
                ['nombres' => $nombres, 'apellido_paterno' => $paterno, 'apellido_materno' => $materno, 'correo_personal' => $correo],
            );
            $persona = (int) DB::table('core.persona')->where('tipo_documento', 'DNI')->where('numero_documento', $documento)->value('id_persona');
            DB::table('seguridad.usuario')->updateOrInsert(['correo_institucional' => $correo], [
                'id_persona' => $persona, 'contrasena_hash' => Hash::make('Portal2026!'), 'estado' => 'Activo', 'debe_cambiar_contrasena' => false,
            ]);
            $usuario = (int) DB::table('seguridad.usuario')->where('correo_institucional', $correo)->value('id_usuario');
            $cuenta = User::query()->updateOrCreate(['email' => $correo], ['name' => "{$nombres} {$paterno}", 'password' => Hash::make('Portal2026!')]);
            $cuenta->forceFill(['email_verified_at' => $cuenta->email_verified_at ?? now()])->save();
            $cuenta->assignRole(Role::findOrCreate(self::ROL_PERSONAL, 'web'));
            DB::table('bienestar.especialista')->updateOrInsert(['id_usuario' => $usuario], [
                'id_especialidad' => DB::table('bienestar.especialidad')->where('nombre', $especialidad)->value('id_especialidad'),
                'registro_profesional' => $registro, 'activo' => true,
            ]);
            $especialista = $this->especialista($correo);
            foreach ([1, 2, 3, 4, 5] as $dia) {
                DB::table('bienestar.horario_disponible')->updateOrInsert(
                    ['id_especialista' => $especialista, 'dia_semana' => $dia, 'hora_inicio' => '09:00'],
                    ['hora_fin' => '13:00', 'vigente_desde' => '2026-08-24'],
                );
            }
        }
    }

    /** Perfil socioeconómico, condiciones y deportes de los primeros estudiantes. */
    private function estudiantes(): void
    {
        $perfiles = [
            '2026010001' => [4, 'Propia', 'Hasta S/ 1 500', 'Pobre no extremo'],
            '2026010003' => [6, 'Alquilada', 'Hasta S/ 1 000', 'Pobre'],
            '2026010005' => [7, 'Alquilada', 'Hasta S/ 1 000', 'Pobre extremo'],
            '2026010009' => [5, 'Familiar', 'Hasta S/ 1 000', 'Pobre'],
            '2026010011' => [3, 'Propia', 'Hasta S/ 2 500', 'No pobre'],
        ];
        $evaluador = $this->especialista('trabajo.social@portal.local');
        foreach ($perfiles as $codigo => [$integrantes, $vivienda, $ingreso, $clasificacion]) {
            DB::table('bienestar.perfil_socioeconomico')->updateOrInsert(['id_estudiante' => $this->estudiante($codigo)], [
                'fecha_evaluacion' => '2026-09-14', 'integrantes_hogar' => $integrantes, 'tipo_vivienda' => $vivienda,
                'rango_ingreso_familiar' => $ingreso, 'clasificacion' => $clasificacion, 'evaluado_por' => $evaluador,
            ]);
        }

        foreach (['2026010005' => 'Procedente de provincia', '2026010009' => 'Trabajador', '2026010012' => 'Madre o padre de familia'] as $codigo => $condicion) {
            DB::table('bienestar.estudiante_condicion')->updateOrInsert(
                ['id_estudiante' => $this->estudiante($codigo), 'id_tipo_condicion' => DB::table('bienestar.tipo_condicion')->where('nombre', $condicion)->value('id_tipo_condicion')],
                ['fecha_registro' => '2026-09-14'],
            );
        }
        foreach (['2026010002' => 'Ajedrez', '2026010004' => 'Vóley', '2026010007' => 'Fútbol', '2026010010' => 'Vóley'] as $codigo => $deporte) {
            DB::table('bienestar.estudiante_deporte')->updateOrInsert(
                ['id_estudiante' => $this->estudiante($codigo), 'id_deporte' => DB::table('bienestar.deporte')->where('nombre', $deporte)->value('id_deporte')],
            );
        }
    }

    /** Trámites del catálogo con sus requisitos documentales. */
    private const TRAMITES = [
        'Beca de comedor universitario' => ['Bienestar Universitario', 5, [['Copia del DNI', 'pdf,jpg,png'], ['Constancia de matrícula', 'pdf'], ['Declaración jurada de ingresos', 'pdf']]],
        'Exoneración de pago de derechos académicos' => ['Oficina de Servicio Social', 10, [['Copia del DNI', 'pdf,jpg,png'], ['Ficha socioeconómica firmada', 'pdf']]],
        'Apoyo con materiales de estudio' => ['Bienestar Universitario', 7, [['Constancia de matrícula', 'pdf']]],
    ];

    /** Solicitudes de apoyo en cada estado del trámite: enviada, recibida, observada, remitida, aprobada y rechazada. */
    private function solicitudes(): void
    {
        $secretaria = $this->usuario('secretaria@portal.local');
        $evaluador = $this->especialista('trabajo.social@portal.local');
        $tipos = [];
        foreach (self::TRAMITES as $nombre => [$unidad, $plazo, $requisitos]) {
            DB::table('bienestar.tipo_solicitud')->updateOrInsert(['nombre' => $nombre], [
                'descripcion' => "Trámite de {$unidad}.", 'unidad_responsable' => $unidad, 'plazo_dias_habiles' => $plazo,
                'base_normativa_fuente' => 'Reglamento de Bienestar Universitario', 'estado_verificacion' => 'verificado', 'activo' => true,
            ]);
            $tipo = (int) DB::table('bienestar.tipo_solicitud')->where('nombre', $nombre)->value('id_tipo_solicitud');
            $tipos[$nombre] = $tipo;
            foreach ($requisitos as $orden => [$requisito, $formatos]) {
                DB::table('bienestar.tipo_solicitud_requisito')->updateOrInsert(['id_tipo_solicitud' => $tipo, 'nombre' => $requisito], [
                    'descripcion' => "Adjunta {$requisito}.", 'es_obligatorio' => true, 'formatos_permitidos' => $formatos, 'tamano_maximo_mb' => 5, 'orden' => $orden + 1,
                ]);
            }
        }

        $beca = 'Beca de comedor universitario';
        $exoneracion = 'Exoneración de pago de derechos académicos';
        $materiales = 'Apoyo con materiales de estudio';
        // código, beneficio, trámite, motivo, estado, solicitada, resuelta, observación de la secretaría, dictamen
        $casos = [
            ['2026010001', 'Beca de alimentación', $beca, 'Mis padres redujeron sus ingresos este año.', 'enviada', '2026-11-20 09:00:00-05', null, null, null],
            ['2026010002', 'Apoyo de materiales', $materiales, 'Necesito libros de cálculo para este ciclo.', 'recibida', '2026-11-18 10:30:00-05', null, null, null],
            ['2026010004', 'Exoneración de pensión', $exoneracion, 'Mi familia atraviesa dificultades económicas.', 'observada', '2026-11-12 08:45:00-05', null, 'Falta la ficha socioeconómica firmada.', null],
            ['2026010011', 'Beca de movilidad', $beca, 'El pasaje diario me cuesta más de lo que puedo pagar.', 'remitida', '2026-11-05 12:00:00-05', null, null, null],
            ['2026010005', 'Beca de movilidad', $beca, 'Vivo a una hora de la universidad y el pasaje es una carga.', 'aprobada', '2026-09-20 10:00:00-05', '2026-09-30 12:00:00-05', null, 'Cumple los requisitos del trámite.'],
            ['2026010009', 'Exoneración de pensión', $exoneracion, 'Trabajo medio tiempo para pagar mis estudios.', 'aprobada', '2026-09-22 11:30:00-05', '2026-10-02 15:00:00-05', null, 'La ficha socioeconómica acredita la necesidad.'],
            ['2026010003', 'Apoyo de materiales', $materiales, 'Necesito libros para los cursos de matemática.', 'rechazada', '2026-10-01 08:15:00-05', '2026-10-08 10:00:00-05', null, 'El estudiante ya recibió este apoyo en el semestre.'],
        ];
        $flujo = [
            'enviada' => ['enviada'], 'recibida' => ['enviada', 'recibida'], 'observada' => ['enviada', 'recibida', 'observada'],
            'remitida' => ['enviada', 'recibida', 'remitida'], 'aprobada' => ['enviada', 'recibida', 'remitida', 'aprobada'], 'rechazada' => ['enviada', 'recibida', 'remitida', 'rechazada'],
        ];

        foreach ($casos as [$codigo, $beneficio, $tramite, $motivo, $estado, $solicitada, $resuelta, $observacion, $dictamen]) {
            $revisada = in_array($estado, ['recibida', 'observada', 'remitida', 'aprobada', 'rechazada'], true);
            $remitida = in_array($estado, ['remitida', 'aprobada', 'rechazada'], true);
            DB::table('bienestar.solicitud_apoyo')->updateOrInsert(
                ['id_estudiante' => $this->estudiante($codigo), 'id_beneficio' => DB::table('bienestar.beneficio')->where('nombre', $beneficio)->value('id_beneficio'), 'solicitada_en' => $solicitada],
                [
                    'motivo' => $motivo, 'estado' => $estado, 'resuelta_en' => $resuelta, 'evaluado_por' => $resuelta === null ? null : $evaluador,
                    'id_tipo_solicitud' => $tipos[$tramite], 'folio_externo_confirmado' => $remitida,
                    'revisado_por_secretaria' => $revisada ? $secretaria : null, 'fecha_revision_secretaria' => $revisada ? CarbonImmutable::parse($solicitada)->addDay() : null,
                    'fecha_remision_bienestar' => $remitida ? CarbonImmutable::parse($solicitada)->addDays(2) : null,
                    'observacion_general_secretaria' => $observacion, 'observacion_dictamen' => $dictamen,
                ],
            );
            $solicitud = (int) DB::table('bienestar.solicitud_apoyo')->where('id_estudiante', $this->estudiante($codigo))->where('solicitada_en', $solicitada)->value('id_solicitud');
            $anterior = null;
            foreach ($flujo[$estado] as $paso => $nuevo) {
                DB::table('bienestar.solicitud_historial')->updateOrInsert(['id_solicitud' => $solicitud, 'estado_nuevo' => $nuevo], [
                    'estado_anterior' => $anterior, 'cambiado_por' => $paso === 0 ? null : $secretaria, 'cambiado_en' => CarbonImmutable::parse($solicitada)->addDays($paso),
                ]);
                $anterior = $nuevo;
            }
        }
    }

    /** Detecta el riesgo académico del período activo con los datos reales de la matrícula. */
    private function alertas(): int
    {
        $periodo = (string) DB::table('core.periodo_academico')->whereRaw("upper(estado) in ('ACTIVO', 'EN_CURSO')")->orderByDesc('fecha_inicio')->value('codigo');
        if ($periodo === '') {
            return 0;
        }
        app(RiesgoAcademicoService::class)->detectarYActualizarAlertas($periodo);

        return (int) DB::table('bienestar.alerta_riesgo')->where('periodo', $periodo)->count();
    }

    /** Casos en distinto estado, con citas, derivaciones e historial de cambios. */
    private function casos(): void
    {
        $director = $this->usuario('director@portal.local');
        $psicologia = $this->especialista('psicologia.bienestar@portal.local');
        $social = $this->especialista('trabajo.social@portal.local');
        $medicina = $this->especialista('medicina.bienestar@portal.local');
        $casos = [
            ['2026010003', 'Psicológico', $psicologia, 'Ansiedad frente a los exámenes; bajó su rendimiento este semestre.', 'En seguimiento', '2026-10-05 10:00:00-05', null],
            ['2026010005', 'Social', $social, 'Dificultades de vivienda y de traslado desde su provincia.', 'Abierto', '2026-11-12 09:30:00-05', null],
            ['2026010009', 'Social', $social, 'Conflicto entre horario laboral y de clases.', 'Cerrado', '2026-09-23 11:00:00-05', '2026-10-28 16:00:00-05'],
            ['2026010011', 'Salud', $medicina, 'Control médico por cuadros repetidos de gripe y cansancio.', 'Abierto', '2026-11-16 08:45:00-05', null],
        ];

        foreach ($casos as [$codigo, $tipo, $especialista, $descripcion, $estado, $abierto, $cerrado]) {
            $estudiante = $this->estudiante($codigo);
            DB::table('bienestar.caso_bienestar')->updateOrInsert(
                ['id_estudiante' => $estudiante, 'descripcion' => $descripcion],
                [
                    'id_tipo_caso' => DB::table('bienestar.tipo_caso')->where('nombre', $tipo)->value('id_tipo_caso'),
                    'id_especialista_responsable' => $especialista, 'estado' => $estado, 'abierto_en' => $abierto, 'cerrado_en' => $cerrado,
                ],
            );
            $caso = (int) DB::table('bienestar.caso_bienestar')->where('id_estudiante', $estudiante)->where('descripcion', $descripcion)->value('id_caso');

            DB::table('bienestar.historial_estado_caso')->updateOrInsert(
                ['id_caso' => $caso, 'estado_nuevo' => 'Abierto'], ['estado_anterior' => null, 'cambiado_por' => $director, 'cambiado_en' => $abierto, 'observacion' => 'Caso registrado.'],
            );
            if ($estado !== 'Abierto') {
                DB::table('bienestar.historial_estado_caso')->updateOrInsert(
                    ['id_caso' => $caso, 'estado_nuevo' => $estado],
                    ['estado_anterior' => 'Abierto', 'cambiado_por' => $director, 'cambiado_en' => $cerrado ?? now()->subDays(10), 'observacion' => 'Cambio de estado por el especialista.'],
                );
            }
            $this->cita($caso, $especialista, now()->subDays(12)->setTime(10, 0), 'Atendida', 'Primera entrevista y plan de trabajo.');
        }

        // Dos citas futuras y una derivación con su seguimiento.
        $caso = (int) DB::table('bienestar.caso_bienestar')->where('estado', 'En seguimiento')->value('id_caso');
        $this->cita($caso, $psicologia, now()->addDays(4)->setTime(10, 0), 'Programada', null);
        $this->cita((int) DB::table('bienestar.caso_bienestar')->where('descripcion', 'like', 'Dificultades de vivienda%')->value('id_caso'), $social, now()->addDays(6)->setTime(11, 0), 'Programada', null);

        DB::table('bienestar.derivacion')->updateOrInsert(
            ['id_caso' => $caso, 'motivo' => 'Evaluación psiquiátrica para descartar un trastorno de ansiedad.'],
            ['id_especialista_destino' => null, 'entidad_externa' => 'Hospital Regional Docente de Trujillo', 'estado' => 'En proceso', 'derivado_en' => now()->subDays(5)],
        );
        $derivacion = (int) DB::table('bienestar.derivacion')->where('id_caso', $caso)->value('id_derivacion');
        DB::table('bienestar.seguimiento_derivacion')->updateOrInsert(
            ['id_derivacion' => $derivacion, 'fecha' => now()->subDays(2)->toDateString()],
            ['descripcion' => 'El hospital confirmó la cita para la próxima semana.', 'registrado_por' => $psicologia],
        );
    }

    private function cita(int $caso, int $especialista, \DateTimeInterface $inicio, string $estado, ?string $notas): void
    {
        $inicio = CarbonImmutable::instance($inicio);
        DB::table('bienestar.cita')->updateOrInsert(
            ['id_caso' => $caso, 'id_especialista' => $especialista, 'estado' => $estado],
            ['inicio' => $inicio->toIso8601String(), 'fin' => $inicio->addMinutes(45)->toIso8601String(), 'modalidad' => 'Presencial', 'notas_atencion' => $notas],
        );
    }

    private function estudiante(string $codigo): int
    {
        return (int) DB::table('core.estudiante')->where('codigo_universitario', $codigo)->value('id_estudiante');
    }

    private function usuario(string $correo): int
    {
        return (int) DB::table('seguridad.usuario')->where('correo_institucional', $correo)->value('id_usuario');
    }

    private function especialista(string $correo): int
    {
        return (int) DB::table('bienestar.especialista')->where('id_usuario', $this->usuario($correo))->value('id_especialista');
    }
}
