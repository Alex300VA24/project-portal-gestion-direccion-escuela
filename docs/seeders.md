# Datos de demostración y seeders

Cómo dejar el portal listo para usarse con datos de prueba. Todo es ficticio y solo para desarrollo y pruebas: las cuentas comparten la contraseña `Portal2026!`.

## 1. Comando único

```bash
docker compose exec -T app php artisan db:seed --class=PortalSeeder --force
```

`PortalSeeder` ejecuta todos los seeders en el orden correcto. Es idempotente: se puede repetir sin duplicar filas. Tarda unos 30 segundos.

El servicio `app` no usa volúmenes, así que si agregas o cambias un seeder hay que reconstruir antes la imagen:

```bash
docker compose build app
docker compose up -d app
```

Reset total (borra la base y la vuelve a crear):

```bash
docker compose down -v
docker compose up -d          # el contenedor migra solo al arrancar
docker compose exec -T app php artisan db:seed --class=PortalSeeder --force
```

## 2. Orden de ejecución

| Paso | Seeder | Qué hace |
| --- | --- | --- |
| 1 | `DatabaseSeeder` | Roles institucionales y las cuentas base |
| 2 | `CotecuPermissionsSeeder`, `CotecuDemoSeeder` | Permisos de COTECU, períodos, facultad, escuela, plan 2020, 17 cursos, sílabos y listas de cotejo |
| 3 | Calidad, Prácticas, Investigación (permisos), Tesis y Seguimiento al Egresado | Los seeders que cada módulo ya traía |
| 4 | `PortalBaseSeeder` | Base académica común y fija la identidad de las cuentas base |
| 4b | `InvestigacionCuentasBaseSeeder`, `GestionPracticasCuentasBaseSeeder` | Vincula las cuentas base con Investigación Formativa (identidad y escuela) y les da rol en Gestión de Prácticas |
| 5 | Seguimiento al Estudiante, Pre Matrícula, Matricular no Regular, Gestión de Horarios, Bienestar | Un seeder por módulo, que solo lee la base del paso 4 |

El paso 3 va antes del 4 a propósito. Los seeders de Tesis y Prácticas crean sus propias personas, reasignan las cuentas base y dejan el período 2026-II «En curso». `PortalBaseSeeder` corre después y restablece la identidad de las cuatro cuentas base (personas `70000001` a `70000004`) y el estado y las fechas de los períodos. Así todos los módulos ven al mismo director, secretaria, profesor y alumno.

## 3. Cuentas

| Cuenta | Rol | Para qué sirve |
| --- | --- | --- |
| `director@portal.local` | director_escuela | Coordinación de todos los módulos |
| `secretaria@portal.local` | secretaria | Recepción de lotes, ventanas de prematrícula, horarios |
| `profesor@portal.local` | profesor | Tutor, docente con sílabos y disponibilidad |
| `alumno@portal.local` | alumno | Estudiante `2026010001`, sin prematrícula para recorrer el flujo completo |
| `comite@portal.local` | comite_calidad | Comité de Calidad |
| `docente-ajeno@portal.local` | profesor | Segundo docente, para probar el filtrado por docente |
| `psicologia.bienestar@portal.local`, `trabajo.social@portal.local`, `medicina.bienestar@portal.local` | bienestar | Personal de Bienestar: bandeja de casos, solicitudes, alertas y catálogo de trámites |
| `director-cotecu@portal.local` | `director_cotecu` | Director de COTECU; conserva sus permisos directos y tiene un rol para que el portal lo reconozca |

Los demás módulos agregan sus propias cuentas (`practicas.*`, `asesor@`, `jurado1@` a `jurado3@`, `alumno2@`, `alumno3@`).

## 4. Base académica común (`PortalBaseSeeder`)

- 3 modalidades de ingreso y 6 ambientes (4 aulas y 2 laboratorios).
- 3 docentes nuevos, que con `DOC-DEMO` y `DOC-AJENO` suman 5.
- 12 estudiantes del plan 2020, con códigos `2026010001` a `2026010012`. El primero es el Alumno Demo.
- Secciones de 2026-II para todos los cursos de los ciclos 1 y 2, secciones de 2026-I del primer ciclo y capacidad de 40 en las que no la tenían.
- Prerrequisitos entre cursos del plan 2020.

`app/Shared/Database/Seeders/TrayectoriaDemo.php` guarda las notas de 2026-I de los 12 estudiantes. Pre Matrícula, Matricular no Regular y Seguimiento al Estudiante calculan de ahí sus cifras, de modo que el historial, las matrículas y las alertas cuentan la misma historia. Ejemplo: el estudiante `2026010003` desaprueba 13 de 15 créditos, repite cursos en 2026-II, aparece «En riesgo» en el SAT y tiene una alerta abierta.

## 5. Datos por módulo

Cada seeder también crea los permisos Spatie del módulo y se los asigna a los roles. Se pueden ejecutar solos si la base académica ya existe:

```bash
docker compose exec -T app php artisan db:seed --class="App\Modules\PreMatricula\Database\Seeders\PreMatriculaSeeder" --force
```

| Módulo | Seeder | Contenido |
| --- | --- | --- |
| Seguimiento al Estudiante | `SeguimientoEstudianteSeeder` | Permisos por rol; tipos de atención, motivos, dimensiones de brecha y parámetros del SAT; identidad de cada cuenta; ámbito de coordinación, de secretaría y tutores habilitados; perfil de ingreso, brechas y situación académica de 12 estudiantes; 12 asignaciones de tutor; 3 solicitudes de tutoría (pendiente, programada y atendida); un programa de nivelación con grupo, sesiones, asistencia y notas |
| Pre Matrícula | `PreMatriculaSeeder` | Permiso de acceso; ventana ordinaria de 2027-I abierta (desde hace 3 días hasta dentro de 25); historial académico de 2026-I y 2026-II; límites de créditos; 5 prematrículas registradas con su constancia PDF y 1 en borrador. El Alumno Demo no tiene solicitud |
| Matricular no Regular | `GestionMatriculasSeeder` | Permiso de acceso (director, secretaría, alumno y profesor); cronogramas de 2026-I y 2026-II; 24 matrículas con su detalle; componentes de evaluación y notas de 2026-I; actas (cerradas y abiertas); asistencia; un límite de créditos y una reserva; los 14 casos de matrícula no regular que salen de la matrícula de 2026-II (cursos que el estudiante desaprobó en 2026-I y vuelve a llevar), con cuatro de ellos en estados distintos y con bitácora |
| Gestión de Horarios | `GestionHorariosSeeder` | Permiso de acceso; 6 restricciones; grilla de bloques de 2026-II y 2027-I; oferta de ambos períodos; 28 actividades con docente y ambiente; disponibilidad del Profesor Demo; un bloqueo de laboratorio; 2 aperturas de repetición; horario v1 publicado y v2 en revisión |
| Bienestar | `BienestarSeeder` | Permisos y roles del módulo; catálogos de especialidades, tipos de caso y de condición, beneficios y deportes; 3 especialistas con cuenta de acceso (rol `bienestar`) y horario; perfiles socioeconómicos; 3 trámites con sus requisitos; 7 solicitudes de apoyo, una por cada estado del trámite, con su historial; 4 casos con citas, derivación e historial; y las alertas de riesgo académico, que se detectan con la matrícula real de 2026-II (26 alertas) |

Los seeders que ya existían (Calidad, Prácticas, Tesis, Seguimiento al Egresado) mantienen su contenido. Investigación Formativa solo recibe sus permisos: su `InvestigacionDemoSeeder` exige una base desechable con `_test_demo_` en el nombre y las variables `IF_DEMO_MODE` e `IF_DEMO_PASSWORD`; se ejecuta aparte según `docs/investigacion-formativa/`.

## 6. Matricular no Regular y Bienestar

Matricular no Regular es la fuente de datos académicos de Bienestar. Bienestar declara qué necesita (`FuenteAcademicaInterface`) y `App\Shared\Services\Integraciones\FuenteAcademicaDesdeMatricula` se lo entrega desde `gestion_matriculas`: veces que se cursó un curso, inasistencia, créditos matriculados y pendientes de egreso, y promedio ponderado. Con esos datos `php artisan bienestar:detectar-riesgo 2026-II` crea las alertas automáticas (tercera matrícula, inasistencias y créditos insuficientes). `BienestarSeeder` lo ejecuta al final.

Cada rol entra a su panel desde `/gestion-matriculas/entrada`:

| Cuenta | Qué ve en Matricular no Regular |
| --- | --- |
| `director@portal.local` | Casos, bitácora, alertas y reportes (PDF y Excel); además las notas de todos y la reapertura de actas |
| `secretaria@portal.local` | Casos, bitácora, alertas y reportes |
| `profesor@portal.local` | Sus secciones: registra la nota de cada componente y cierra el acta |
| `alumno@portal.local` | Sus notas por componente, la nota final y su asistencia |

## 7. Demanda de Pre Matrícula para Gestión de Horarios

El «número de estudiantes por curso» que necesita Horarios sale de la prematrícula enviada. Para copiarlo a `gestion_horarios.demanda_curso` (la integración es de consola y está apagada salvo que se active para el comando):

```bash
docker compose exec -T -e HORARIOS_INTEGRACION_HABILITADA=true app php artisan horarios:sincronizar-demanda 3 --simular   # solo muestra
docker compose exec -T -e HORARIOS_INTEGRACION_HABILITADA=true app php artisan horarios:sincronizar-demanda 3              # aplica
```

El `3` es el `id_periodo` de 2027-I, el que tiene la ventana de prematrícula abierta. Con los datos de demostración da 5 cursos con demanda y 16 solicitudes. La instantánea se versiona y es idempotente: repetirla sin cambios no crea otra versión. No dejes la variable activada de forma permanente sin revisar `app/Modules/GestionHorarios/docs/ACTIVACION_INSTITUCIONAL_PREMATRICULA.md`: bloquea las altas manuales de asociaciones en Horarios.

## 8. Límites conocidos

- **Gestión de Horarios** ya tiene las tablas de demanda y oferta (PR 16 y 17), pero `GestionHorariosSeeder` solo carga las que usa su demostración. La demanda de Pre Matrícula (estudiantes por curso) no se copia sola: la integración está apagada por defecto (`HORARIOS_INTEGRACION_HABILITADA`) y se aplica con el comando de la sección 7. La generación con el motor CP-SAT no está configurada (ver `docs/observaciones-integracion-horarios.md`). Con rol de director, `/gestion-horarios/administracion/horarios` responde 403 porque el módulo exige proveedores institucionales de escuela y de identidad que no existen todavía; es el cierre por defecto que describe su documentación, no un fallo del seeder.
- **Investigación Formativa** y **Gestión de Prácticas** exigen vínculos propios además del rol institucional. Investigación pide `identidad_usuario` y alcance de escuela; Prácticas pide un rol `practicas_*` (el director es `practicas_administrador`, el profesor `practicas_supervisor` y el alumno `practicas_estudiante`). Sin ellos el módulo responde 403. La secretaría no tiene rol en Prácticas. Investigación no trae cursos ni secciones demo en `PortalSeeder`; sus pantallas abren, pero vacías.
- **Tesis** reasigna las cuentas base a personas propias. Tras `PortalSeeder`, `alumno@portal.local` ya no es el estudiante de la demo de Tesis; esa demo la llevan `alumno2@` y `alumno3@`, y `profesor@` deja de ser el docente `DOC-105`.
- `DatosPruebaSeeder` de Seguimiento al Egresado no era idempotente (insertaba los planes sin clave natural) y falló en la segunda ejecución. Ahora se omite si los datos ya existen.
- Las fechas de la ventana de prematrícula son relativas a la fecha de ejecución. Si pasan 25 días, vuelve a ejecutar `PreMatriculaSeeder` para abrirla de nuevo.
- Los archivos (sílabos, evidencias, materiales de nivelación) son rutas simuladas: no hay archivos reales detrás.
