# Matricular no Regular

Módulo `gestion-matriculas` (esquema PostgreSQL `gestion_matriculas`). Da seguimiento a los estudiantes que llevan un curso por segunda o tercera vez, y registra las notas de cada sección. Es también la fuente de datos académicos de Bienestar.

## Qué hace cada rol

Todos entran por `/gestion-matriculas/entrada`, que los lleva a su panel.

| Rol | Pantallas |
| --- | --- |
| Director de escuela | Inicio con alertas y casos prioritarios; alumnos no regulares; bitácora; reportes en PDF y Excel; notas de todos los estudiantes (solo lectura) y reapertura de actas |
| Secretaría | Inicio, alumnos no regulares, bitácora y reportes |
| Profesor | Sus secciones: notas por componente de evaluación, cálculo de la nota final y cierre del acta |
| Alumno | Sus notas por componente, la nota final de cada curso, su asistencia y un aviso si lleva un curso por segunda o tercera vez |

## Cómo funciona el seguimiento

- **Casos.** Un caso es un estudiante en un curso de un período con su número de matrícula (2 o más), motivo y estado (`Riesgo alto`, `En seguimiento`, `Sin contacto`, `Regularizado`). Salen solos de la matrícula (botón «Detectar casos en la matrícula»: cada curso que el estudiante ya desaprobó antes y vuelve a llevar) o se registran a mano. Una tercera matrícula entra en riesgo alto.
- **Bitácora.** Cada caso tiene entradas con categoría, motivo, observación, acuerdo y fecha de la próxima revisión. Las entradas del sistema no cuentan como seguimiento. Registrar una entrada pasa un caso «Sin contacto» a «En seguimiento».
- **Alertas.** No se guardan: se calculan cada vez (caso sin seguimiento, estudiante sin contacto, revisión próxima en 7 días o vencida). Solo se recuerdan las que el usuario descartó.
- **Reportes.** Resumen por estado, casos por curso y listado, con los mismos filtros en pantalla, PDF y Excel.

## Notas

El docente califica cada componente de evaluación de sus secciones (0 a 20). La nota final es el promedio ponderado y se calcula cuando el estudiante tiene todos los componentes. Aprobatoria desde 10,5, el mismo corte de `v_historial_academico`. Al cerrar el acta las notas dejan de poder cambiarse; solo la dirección la reabre. Si una sección no tiene componentes, el docente puede crear los de siempre (práctica 30 %, parcial 30 %, final 40 %).

## Datos

Tablas nuevas (migración `2026_11_25_000001_create_seguimiento_no_regular_tables`): `caso_no_regular`, `bitacora_caso` y `alerta_descartada`. El resto del esquema (matrícula, detalle, componentes, notas, actas, asistencia, cronogramas, límites y reservas) ya existía. Datos de demostración: `GestionMatriculasSeeder` (ver `docs/seeders.md`).

## Relación con Bienestar

`RegistrosAcademicos` entrega, por período, cuántas veces cursó cada estudiante un curso, su inasistencia, los créditos matriculados y pendientes, y su promedio ponderado. Bienestar los consume por un contrato (`FuenteAcademicaInterface`) y el puente está en `app/Shared/Services/Integraciones/FuenteAcademicaDesdeMatricula.php`. Con eso `bienestar:detectar-riesgo` genera las alertas automáticas.

## Qué se tomó del prototipo `matricula-no-regular/`

La carpeta `matricula-no-regular/` es un prototipo independiente (Laravel 12, SQLite y un archivo JSON). De él se llevaron al módulo los casos, la bitácora, las alertas, los reportes en PDF y Excel y el flujo de notas. Lo que cambió:

| Prototipo | Módulo |
| --- | --- |
| Casos, bitácora y alertas descartadas en `storage/app/data/state.json` | Tablas del esquema `gestion_matriculas` |
| Casos cargados de un reporte fijo | Casos que salen de la matrícula real, más registro manual |
| El alumno escribía su propia nota y el profesor la validaba | El docente califica por componente y cierra el acta; el alumno solo consulta |
| Login, usuarios y roles propios | Los del portal (Spatie): `director_escuela`, `secretaria`, `profesor`, `alumno` |
| Configuración y «restablecer datos» | No se llevaron: el período sale del calendario académico y no hay datos que restablecer |
| Buscador `/api/buscar` | No se llevó: la lista de casos tiene su propio filtro |

Pruebas: `tests/Feature/GestionMatriculas/SeguimientoNoRegularTest.php`.
