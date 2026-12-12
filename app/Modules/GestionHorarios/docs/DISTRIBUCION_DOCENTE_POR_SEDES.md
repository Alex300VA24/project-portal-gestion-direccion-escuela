# Planificación, disponibilidad y publicación por sedes

Base de revisión: `df7c835ae9bd31edad0f22b7ab77a981ed430eba`.
Rama: `fix/horarios-sedes-disponibilidad`. Cambios sin commit, pendientes de revisión personal.

## Flujo integrado

La administración está en `/gestion-horarios/administracion`. Los enlaces de oferta, secciones, asignación, disponibilidad, ambientes, restricciones y horarios abren el mismo espacio académico con la etapa correspondiente. El periodo, plan, sede y propuesta abiertos se conservan en la URL.

1. Registrar demanda estimada, vacantes ofertadas y capacidad de sección. Se puede comenzar sin Prematrícula.
2. Importar opcionalmente la captura del contrato `ProveedorDemandaAcademica`. La fuente disponible agrega por curso y no identifica sede: la secretaria confirma expresamente su distribución a la sede seleccionada. Se conserva la captura original y se permiten ajustes posteriores. No se interpreta demanda como matrícula efectiva.
3. Dimensionar la población programable `min(demanda, vacantes)` en `ceil(poblacion/capacidad)` secciones equilibradas. Los códigos siguen A, B, ..., Z, AA. La distribución regular y la de repetición se guardan separadamente.
4. Generar teoría, práctica y laboratorio según las horas del curso. Los subgrupos LAB tienen tamaños equilibrados y respetan el aforo académico configurado y los ambientes de la sede. Se pueden editar código, población y capacidad; reducir grupos asignados exige resolver primero sus asignaciones.
5. Asignar docentes a secciones o actividades mediante selección múltiple. Se pueden copiar asignaciones de otra sección o periodo. Las actividades pendientes quedan identificadas. Las actividades compartidas de teoría o práctica conservan una única ocupación física y docente.
6. Configurar calendario, ambientes y disponibilidad. Habilitar Valle no elige un día. El docente o la administración seleccionan un único día habilitado y registran intervalos concretos. Trujillo se bloquea durante esa jornada completa.
7. Generar conjuntamente las dos sedes o crear un borrador manual. El editor permite colocar, mover, eliminar, fijar y duplicar sesiones/propuestas, copiar distribuciones compatibles y cambiar docente o distribución de horas de una actividad del periodo. Cambiar su distribución conserva las horas curriculares y retira sus sesiones del borrador para volver a colocarlas.
8. Validar con los validadores independientes. Dirección aprueba y publica; secretaría prepara y revisa. Una publicación previa se archiva al publicar su reemplazo. Los resultados anteriores se conservan.
9. Consultar `/gestion-horarios/consulta` y descargar PDF o Excel. Los filtros incluyen periodo, sede, ciclo, sección, docente y ambiente. La sede del estudiante procede de su contexto académico registrado y prevalece sobre parámetros de URL.

Cada operación manual se guarda transaccionalmente; un borrador incompleto puede recuperarse, pero no aprobarse ni publicarse. Las sesiones fijadas se transmiten a las siguientes ejecuciones de CP-SAT. La generación parcial conserva su carácter de borrador hasta validar la cobertura completa.

## Esquema y compatibilidad con Core

Las tres migraciones nuevas pertenecen al módulo:

- `2026_12_11_000001_add_planificacion_sedes.php` amplía `declaracion_disponibilidad` y crea `calendario_periodo`, `seccion_sede`, `ambiente_sede` y `propuesta_sedes`.
- `2026_12_12_000001_integrate_academic_workflow.php` crea `vacante_sede`, `seccion_planificada`, `actividad_planificada`, `revision_propuesta` y `estudiante_sede`; enlaza las propuestas con `horario` y adapta sus autores/validaciones a `public.users`.
- `2026_12_12_000002_enforce_joint_integrity.php` exige el enlace institucional de cada propuesta y corrige explícitamente las reglas históricas `R-DISPONIBILIDAD` y `R-HORAS` de BLANDA a DURA. Disponibilidad y cobertura horaria son obligatorias; no se cambian sus pesos ni las preferencias restantes. El seeder utiliza también DURA.

`seccion_planificada` es una extensión académica propia. Su UUID y su unicidad `(periodo, curso_plan, sede, codigo, tipo)` permiten A/B en ambas sedes sin cambiar la unicidad compartida de `core.seccion` ni emplear códigos visibles artificiales. El contrato histórico de secciones Core sigue disponible para escenarios que lo utilizan.

Cada `propuesta_sedes` enlaza un único `horario` institucional. Su identidad permanece al editar o revalidar; `revision_propuesta` conserva entrada, resultado, huella, actor y fecha de cada revisión. La migración incorpora también las propuestas anteriores, sin eliminarlas. No existen estados de publicación separados para las propuestas conjuntas.

| Estado institucional | Uso en el flujo |
|---|---|
| BORRADOR | Edición manual o generación parcial; puede estar incompleto. |
| GENERADO / EN_REVISION | Propuesta pendiente de validación o revisión. |
| VALIDADO | Cobertura completa y restricciones verificadas. |
| APROBADO | Dirección aprobó tras validar contra la preparación vigente. |
| PUBLICADO | Disponible para consulta y exportación. |
| ARCHIVADO | Versión conservada en el historial. |

La huella institucional de validación incluye la entrada, resultado y revisión de la propuesta conjunta. Se preserva el cálculo histórico para horarios sin ese enlace. Los disparadores originales de transiciones siguen activos; la nueva protección impide modificar una propuesta aprobada, publicada o archivada. Para editarla se crea otra versión por duplicación. La segunda migración es de avance: su reversión requiere exportar y tratar previamente propuestas y revisiones, y `down()` impide una pérdida automática de historial.

Los docentes y ambientes mantienen sus identificadores reales de Core. Las sedes usan las claves locales estables `TRUJILLO` y `VALLE_JEQUETEPEQUE`; sus asociaciones no se infieren del nombre del ambiente o sección.

## Motor y validadores

```mermaid
flowchart LR
 A[Demanda y vacantes] --> B[Secciones y actividades]
 B --> C[Asignaciones, disponibilidad y ambientes]
 C --> D[MotorSedes: captura PostgreSQL]
 D --> E[Prevalidación]
 E --> F[CP-SAT H01-H24]
 F --> G[Validadores independientes]
 G --> H[Horario y revisiones]
 H --> I[Editor manual]
 I --> G
 H --> J[Aprobación y publicación]
 J --> K[Consulta, PDF y Excel]
```

El código ejecutable está incluido en `Engine/python`; el portal no depende de archivos del proyecto de referencia ni de rutas de una computadora. `MotorSedes` conserva el adaptador de secciones Core y utiliza `EntradaOfertaPlanificada` cuando existe oferta propia activa del periodo.

H24 es HARD tanto en CP-SAT como en el validador independiente: un docente habilitado solo puede impartir Valle en su día elegido; ese día no puede impartir Trujillo; un no habilitado no puede impartir Valle. Se respetan los intervalos declarados, cruces de docentes, ambientes, secciones, capacidades y horas académicas. No se amplía disponibilidad ni se relajan restricciones para obtener soluciones.

La prevalidación detecta día pendiente, docente sin asignar, capacidad insuficiente, duración incompatible y horas disponibles insuficientes. Por ejemplo, ocho horas en Valle con seis horas compatibles impiden ejecutar el motor.

Las actividades compartidas agregadas utilizan `POBLACION_COMPARTIDA_AGREGADA_V1`: participantes, población por sección, población total e identidad física explícitas; no inventan estudiantes. El constructor y los validadores comprueban los recursos de todos los participantes. El contrato histórico con padrones nominales permanece independiente.

Las repeticiones registran su ciclo asistente. No se inventan conflictos nominales entre estudiantes cuando solo hay demanda agregada. Los bloqueos parametrizados `BLOQUEO_SEMANAL_V1` se traducen explícitamente a restricciones por periodo, ciclo, docente o ambiente; también se conserva la lectura del contrato histórico equivalente. Una restricción no traducible produce un error y no se omite silenciosamente.

Antes de aprobar o publicar se compara la preparación vigente y se ejecuta validación independiente. Cambios en vacantes, actividades, docentes, disponibilidad, bloques, calendario o ambientes exigen nueva revisión. Las publicaciones existentes utilizan sus instantáneas y no se regeneran automáticamente.

## Instalación y ejecución

```powershell
composer install
python -m venv .venv-horarios
.venv-horarios/Scripts/python -m pip install -r app/Modules/GestionHorarios/Engine/python/requirements.txt
```

Configurar `HORARIOS_PYTHON` con el intérprete del entorno en la configuración local de despliegue. Las dependencias PDF/Excel existentes son Dompdf y PhpSpreadsheet. ReportLab y PyMuPDF solo se utilizan para preparar/revisar el informe de pruebas, no para ejecutar el módulo.

```powershell
$env:HORARIOS_PYTHON=(Resolve-Path '.venv-horarios/Scripts/python.exe').Path
```

Después de revisar la conexión PostgreSQL de destino:

```powershell
php artisan module:migrate gestion-horarios --force
npm ci
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Este comando aplica las migraciones pendientes de infraestructura compartida y Gestión de Horarios. Para preparar una base de pruebas nueva con todos los módulos, usar `module:migrate all`. Durante la intervención las migraciones se aplican exclusivamente a bases nuevas de pruebas; no se modifica la base de trabajo del usuario.

## Pruebas reproducibles

`FlujoAcademicoSedesTest` prueba dimensionamiento, independencia por sede, motor real, edición, validación, estados, exportación, propuestas compartidas y fijaciones. `PlanificacionSedesPostgresTest` cubre H24, persistencia por periodo, concurrencia y restricciones de disponibilidad. Requieren una base nueva, migrada y con prefijo `horarios_sedes_test_`.

```powershell
php vendor/bin/phpunit tests/Feature/GestionHorarios/FlujoAcademicoSedesTest.php tests/Feature/GestionHorarios/PlanificacionSedesPostgresTest.php tests/Feature/GestionHorariosDatabaseTest.php
python -B -m unittest discover -s tests/Feature/GestionHorarios/python -p 'test_*.py'
node --test tests/Feature/GestionHorarios/javascript/seleccion-multiple.test.mjs tests/Feature/GestionHorarios/javascript/borrador-semanal.test.mjs
```

La prueba de navegador está en `javascript/flujo-completo.cjs`. La preparación `tests/Support/GestionHorarios/preparar_sedes_navegador.php --flujo` crea exclusivamente registros controlados en esa base aislada. El navegador usa el inicio de sesión normal, operaciones Livewire reales, CP-SAT y descargas HTTP. Configurar `HORARIOS_FIXTURE` con su JSON de salida, `HORARIOS_URL` con el servidor de prueba y `HORARIOS_PLAYWRIGHT`/`HORARIOS_CHROMIUM` cuando los ejecutables no están en las ubicaciones predeterminadas.

Los resultados y capturas se guardan en `output/cierre`, no en el código productivo. El informe final debe distinguir pruebas aprobadas, fallidas y omitidas; disponer de una implementación no acredita por sí solo su verificación.

## Límites de los datos

- La demanda de Prematrícula no tiene desglose por sede; su distribución exige revisión explícita. La alternativa manual es completa.
- La demanda agregada permite programar cohortes y subgrupos, pero no demuestra compatibilidad con elecciones individuales de matrícula no suministradas.
- El motor semanal actual exige duraciones enteras compatibles con los bloques de 60 minutos configurados. Una configuración distinta produce un error concreto; no se modifica el currículo.
- La sede del estudiante debe registrarse en su contexto académico. Si falta, se solicita corregir ese dato en lugar de mostrar otra sede.

Los resultados reales de la última ejecución y las limitaciones de aceptación que permanezcan se registran en `output/pdf/Informe_final_Alexander.pdf`. El generador reproducible está en `tests/Support/GestionHorarios/generar_informe_sedes.py`.
