# Observaciones de integración: Gestión de Horarios (PR #8)

Este documento registra lo que **falta en el PR #8** y que esta rama no inventa ni corrige dentro del módulo.
Se mantiene mientras el PR siga incompleto. Cada punto debe cerrarlo el grupo dueño del módulo.

Estado de la integración: el PR #8 se fusionó sin conflictos de texto. Sin los puntos 1 a 3, varias pantallas fallan al ejecutarse.

## Lo que sí se resolvió en la integración

- **Contrato de demanda con Prematrícula.** Horarios declara `ProveedorDemandaAcademica` pero ningún PR lo implementa.
  Se agregó `App\Modules\PreMatricula\Services\DemandaParaHorarios` (lado Prematrícula, que es dueño de sus datos) y
  `App\Shared\Services\Integraciones\DemandaPrematriculaParaHorarios` y `App\Providers\IntegracionHorariosServiceProvider`, que enlazan el contrato y `IdentidadCursoPlan`. Está en Shared porque un módulo no puede importar a otro (`ModuleStructureTest`).
  Horarios no lee el esquema `prematricula`: lo consume por interfaz.
- **Reglas de la captura:** solo solicitudes `ENVIADA` en su revisión vigente de envío (los borradores no cuentan);
  filtro por escuela mediante `core.plan_estudios`; `completa` solo si el período tiene ventanas y ninguna sigue abierta;
  `version` = fecha del último envío (epoch), estable si no hubo cambios; preferencias de turno acotadas al total.
- **Prueba:** `tests/Unit/Integraciones/DemandaPrematriculaHorariosTest.php` valida la forma de la captura contra `InstantaneaDemanda`.

## Lo que falta en el PR #8 (no resuelto aquí)

### 1. Migraciones sin subir
Sus documentos (`MIGRACIONES_REVISION_PR.md`) hablan de cuatro migraciones de noviembre "sin seguimiento". El PR no las trae.
El código consulta estas tablas, que ninguna migración ni script SQL del PR crea:

| Tabla | Usada por |
|---|---|
| `gestion_horarios.oferta_seccion` | `GestionOfertaSeccion` |
| `gestion_horarios.revision_oferta_pendiente` | oferta académica |
| `gestion_horarios.periodo_seleccionado` | selección de período |
| `gestion_horarios.ejecucion_cpsat_prueba` | `EjecucionesCpsatPrueba` |
| `gestion_horarios.demanda_instantanea` y `demanda_curso` | recepción de demanda (`RepositorioDemandaPostgres`) |
| columna `horario.id_demanda` (+ FK) | vínculo horario - demanda |

Mientras no existan, las pantallas y servicios que las usan fallan con `relation does not exist`.
La recepción de demanda de Prematrícula queda lista del lado de origen, pero no tiene dónde guardarse.
`GestionHorariosSeeder` solo carga las tablas que sí crean las migraciones presentes; nada de lo anterior se simula.

### 2. Dependencia de Composer (resuelta en la integración)
El código importa `PhpOffice\PhpSpreadsheet` (exportación a Excel) y el PR no la declaraba. La integración agrega
`phpoffice/phpspreadsheet` ^5.12 a `composer.json` y `composer.lock`, e instala la extensión `gd` en la imagen Docker
(`zip` ya estaba). Sigue pendiente del PR el cambio al script compartido `dev` que su documentación menciona.

### 3. Motor de horarios
Python y OR-Tools no están configurados en el entorno de la rama. La generación institucional con CP-SAT está deshabilitada
según el propio README del módulo.

### 4. Conteo de tablas del esquema
`ModularDatabaseStructureTest` espera 15 tablas en `gestion_horarios`. Con las migraciones pendientes serían 20 (según su documentación).
Hay que subir las migraciones y ajustar el conteo juntos; no se ajustó aquí para no ocultar la diferencia.

### 5. Seguridad
`RegistroPolicy` del PR autoriza por rol y `develop` usa el permiso `gestion-horarios.view`. El propio documento
`ESTADO_REVISION_PR.md` pide acordar rol, permiso, escuela, vigencia y revocación antes de integrar.

### 6. Pendientes de Prematrícula que afectan a Horarios
- **Ámbito por escuela:** el proveedor ya filtra por escuela, pero las consultas internas de Prematrícula no lo hacen.
- **Historial académico duplicado:** `prematricula.historial_academico` coexiste con `gestion_matriculas.v_historial_academico`.
- **Sin sincronización automática:** la captura se pide al preparar horarios; no hay proceso programado.

### 7. Estado del PR
Es Draft, con descripción vacía. Su README indica que creación, aprobación y publicación institucional no están habilitadas.
La documentación anuncia archivos (migraciones, cambios de Composer y Docker) que no están en el PR.
