# Observaciones de integración: Gestión de Horarios (PR 8, 16 y 17)

Este documento registra el estado de la integración de Gestión de Horarios y lo que **sigue pendiente** en sus PR. Lo que falte lo cierra el grupo dueño del módulo.

Estado: el PR 8 se integró primero y, el 25 de noviembre, los PR 16 y 17 (migraciones de demanda y oferta, dependencias, elaboración y consulta académica, y la sincronización con Prematrícula). Los tres se fusionaron sin conflictos de texto en el módulo; solo hubo que resolver `Dockerfile`, `composer.json`, `bootstrap/providers.php` y `routes/console.php`.

## Cómo llega la demanda de Prematrícula

Horarios solo necesita saber **cuántos estudiantes pidieron cada curso** (y en qué turno). Eso sale de la prematrícula enviada y hay dos caminos, que conviven:

| Camino | Quién lo trae | Qué hace | Estado |
| --- | --- | --- | --- |
| `FuenteDemandaPrematricula` → `gestion_horarios.demanda_curso` | PR 17 | `PreMatricula\Services\FuenteDemandaAgregada` cuenta estudiantes, mañana y tarde por curso del plan; `horarios:sincronizar-demanda {periodo}` guarda una instantánea versionada | Funciona. Apagado por defecto (`HORARIOS_INTEGRACION_HABILITADA`) |
| `ProveedorDemandaAcademica` | Integración local | `PreMatricula\Services\DemandaParaHorarios` entrega la captura y `PrepararDemandaProveedor` la valida sin guardarla | Funciona; solo valida (`VALIDADA_SIN_PERSISTIR`) |

Ambos puentes están en `app/Shared` y en `app/Providers` porque un módulo no puede importar a otro (`ModuleStructureTest`). Comprobado con los datos de demostración: para 2027-I el comando da 5 cursos con demanda y 16 solicitudes, y la aplica como versión 1 (ver `docs/seeders.md`, sección 7).

Reglas de la captura local: solo solicitudes `ENVIADA` en su revisión vigente de envío (los borradores no cuentan); filtro por escuela mediante `core.plan_estudios`; `completa` solo si el período tiene ventanas y ninguna sigue abierta; `version` = fecha del último envío, estable si no hubo cambios. Pruebas: `tests/Unit/Integraciones/DemandaPrematriculaHorariosTest.php` y las de `tests/Unit/GestionHorarios/`.

## Resuelto

- **Migraciones de demanda y oferta.** Ya están: `oferta_seccion`, `revision_oferta_pendiente`, `demanda_instantanea`, `demanda_curso`, `ajuste_demanda` y `consolidacion_vacantes`. El esquema `gestion_horarios` tiene ahora 21 tablas y `ModularDatabaseStructureTest` lo refleja.
- **Dependencias.** `phpoffice/phpspreadsheet` en `composer.json`/`composer.lock` y la extensión `gd` (con FreeType y JPEG) en la imagen Docker.

## Pendiente en los PR de Horarios

1. **Integración apagada.** Con `HORARIOS_INTEGRACION_HABILITADA=true` las altas y asociaciones manuales de Horarios quedan bloqueadas fuera del servicio de consolidación. Su documento `ACTIVACION_INSTITUCIONAL_PREMATRICULA.md` pide acordar antes el cierre de prematrícula, los proveedores de Seguridad y Core y la revisión de grupos especiales.
2. **Cierre oficial de prematrícula.** `HORARIOS_INTEGRACION_CIERRE_POR_TRANSICION=false`: terminar una ventana no acredita por sí solo el cierre, así que consolidar vacantes y ajustar demanda siguen bloqueados hasta que Prematrícula lo acredite.
3. **Sincronización programada.** `HORARIOS_INTEGRACION_PERIODO=0` no programa nada y el contenedor no ejecuta el planificador. Por ahora el comando se corre a mano.
4. **Motor de horarios.** Python y OR-Tools no están configurados. La generación institucional con CP-SAT no está habilitada, según el README del módulo.
5. **Seguridad.** `RegistroPolicy` del módulo autoriza por rol y `develop` usa el permiso `gestion-horarios.view`. `ESTADO_REVISION_PR.md` pide acordar rol, permiso, escuela, vigencia y revocación.
6. **Historial académico duplicado.** `prematricula.historial_academico` coexiste con `gestion_matriculas.v_historial_academico`.
7. **Ámbito por escuela.** El proveedor filtra por escuela, pero las consultas internas de Prematrícula no.
