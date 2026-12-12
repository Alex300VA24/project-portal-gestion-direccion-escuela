# Motor CP-SAT del portal

El código ejecutable reside en este directorio. No depende del proyecto de referencia ni de rutas personales. Laravel lo invoca mediante `Symfony Process`, con argumentos separados, entrada JSON por stdin, salida JSON por stdout y progreso por stderr. El límite de entrada es 8 MB; el tiempo del proceso incluye el límite de búsqueda y 60 segundos para construir y validar el modelo.

## Instalación

Desde la raíz del portal, en Windows:

```powershell
python -m venv .venv-horarios
.venv-horarios/Scripts/python -m pip install -r app/Modules/GestionHorarios/Engine/python/requirements.txt
$env:HORARIOS_PYTHON=(Resolve-Path '.venv-horarios/Scripts/python.exe').Path
```

`requirements.txt` fija OR-Tools 9.15.6755. En la verificación se utilizó Python 3.14.1. Configure el intérprete en el despliegue y actualice su caché de configuración si corresponde. No versione el entorno virtual. Dompdf y PhpSpreadsheet son dependencias PHP existentes; ReportLab/PyMuPDF solo preparan el informe de pruebas.

## Contrato JSON

`HORARIOS_MOTOR_V1` contiene `periodo`, `configuracion.calendario`, `secciones`, `actividades`, `docentes`, `ambientes`, `disponibilidades`, `bloqueos`, `sesiones` y `alcance`. Las sesiones guardadas tienen `sesion_motor`, `actividad_id`, `dia`, `inicio`, `fin`, `ambiente_id`, `fijada` y `origen`. Las horas se representan como enteros de la malla semanal; los IDs son cadenas estables.

El perfil por sedes añade esta estructura (fragmento ilustrativo; las identidades proceden de PostgreSQL):

```json
{
  "distribucion_sedes": {
    "version": "SEDES_DOCENTES_V1",
    "trujillo_id": "TRUJILLO",
    "valle_id": "VALLE_JEQUETEPEQUE",
    "docentes": [
      {"docente_id": "ID_CORE", "habilitado_valle": true, "dia_valle": "LUNES"}
    ],
    "sesiones_externas": []
  }
}
```

Las actividades y ambientes incluyen `sede_id`. Los intervalos reales de cada docente están en `disponibilidades`; la selección del día no los sustituye. El contrato por sedes es opcional para los escenarios históricos, cuyos perfiles y padrones explícitos se mantienen.

Operaciones principales: `GENERAR_HORARIO`, `REORGANIZAR_HORARIO`, `COMPLETAR_HORARIO`, `VALIDAR_ENTRADA`, `VALIDAR_HORARIO` y `REVISAR_PROPUESTA`. `VALIDAR_HORARIO` admite cobertura incompleta con `completa: false`; `REVISAR_PROPUESTA` comprueba la cobertura total y el validador histórico. Una regeneración parcial conserva las sesiones fuera del alcance y se guarda como borrador. El despachador en `scripts/motor_aplicacion.py` conserva también las operaciones históricas de medición y perfiles integrados.

La salida utiliza `HORARIOS_RESULTADO_V1`, estado, sesiones y diagnósticos. Se distinguen OPTIMAL, FEASIBLE, INFEASIBLE, UNKNOWN, entrada inválida y fallo de ejecución. Una solución no se publica automáticamente.

## Restricciones y validación

- H01–H24 se aplican en CP-SAT y se revisan independientemente. H24 exige habilitación de Valle, día elegido y disponibilidad registrada; bloquea Trujillo durante ese día y Valle durante los restantes.
- La prevalidación detecta día pendiente, carga superior a las horas compatibles, aforos, ausencia de asignación y duraciones incompatibles. No redondea el currículo ni relaja reglas HARD.
- Las sesiones fijadas se conservan al regenerar y no pueden moverse manualmente sin retirar su fijación.
- `BLOQUEO_SEMANAL_V1` expresa bloqueos globales o por ciclo, docente y ambiente. Las restricciones activas desconocidas producen un error concreto.
- `POBLACION_COMPARTIDA_AGREGADA_V1` identifica una sesión física, secciones participantes y población por sección. Se comprueban aforo, cohortes y disponibilidad de todos los participantes sin fabricar estudiantes nominales.
- La repetición conserva su ciclo asistente y los subgrupos LAB su población y horas. El contrato histórico de padrones y particiones explícitas permanece disponible.

La corrección del catálogo `R-DISPONIBILIDAD` y `R-HORAS` a DURA está declarada en la migración de integridad. No cambia pesos SOFT. La documentación completa de reglas históricas está en los módulos `cpsat_hard` y `cpsat_soft` y sus pruebas.

## Laravel, persistencia y publicación

`PrepararOfertaSedes` dimensiona secciones equilibradas desde demanda y vacantes. `EntradaOfertaPlanificada` captura las actividades y recursos; `MotorSedes` prepara y ejecuta el JSON. `PropuestasHorarios` vincula la propuesta a `gestion_horarios.horario`, conserva revisiones y valida contra la preparación vigente antes de aprobar/publicar. El editor manual usa el mismo validador. La huella exige nueva validación tras cambios académicos; las publicaciones mantienen su instantánea histórica.

## Ejecución reproducible

```powershell
.venv-horarios/Scripts/python -B -m unittest discover -s tests/Feature/GestionHorarios/python -p 'test_*.py'
```

Los casos reproducen H24, insuficiencia de horas y compatibilidad histórica. `FlujoAcademicoSedesTest` ejecuta el motor desde PHP sobre PostgreSQL aislado e incluye actividades compartidas, repetición/LAB y sesiones fijadas. `javascript/flujo-completo.cjs` recorre el portal hasta publicación, consulta y descargas PDF/XLSX reales. No ejecute pruebas que recrean esquemas sobre una base de trabajo.

Instalación del portal, migraciones, estados y límites de los datos: [planificación por sedes](../../docs/DISTRIBUCION_DOCENTE_POR_SEDES.md).
