# Sistema de Gestión de Matrícula No Regular y Seguimiento Académico
Laravel 12 · Escuela de Ingeniería Informática · UNT.

- **Usuarios, roles y notas** → SQLite (`database/database.sqlite`) con migraciones y seeders.
- **Casos de matrícula no regular y bitácora** → siguen en `storage/app/data/state.json` (`DataStore`); la primera vez se cargan desde `database/data/seed.json`.

## Instalación
    cd matricula-no-regular
    composer install                 # solo si falta la carpeta vendor/
    cp .env.example .env && php artisan key:generate   # solo si no existe .env
    touch database/database.sqlite   # (en Windows: type nul > database\database.sqlite)
    php artisan migrate --seed       # crea tablas, los 4 usuarios y notas de demostración
    php artisan serve                # http://127.0.0.1:8000

Al terminar el seeder, la consola imprime la tabla de credenciales. Para restablecer las cuentas (rol, activo y contraseña) ejecuta `php artisan db:seed --class=UserSeeder`.

## Credenciales (contraseña inicial de todos: `Portal2026!`)
| Rol | Correo | Panel |
|---|---|---|
| Director | `director@portal.local` | `/director` |
| Secretaría | `secretaria@portal.local` | `/secretaria` |
| Profesor | `profesor@portal.local` | `/profesor` |
| Alumno | `alumno@portal.local` | `/alumno` |

> Son credenciales de desarrollo. Cámbialas antes de publicar el sistema. Las notas de demostración (`NotaSeeder`) no se cargan con `APP_ENV=production`.

## Permisos por rol (middleware `role:`)
| Sección | Director | Secretaría | Profesor | Alumno |
|---|:-:|:-:|:-:|:-:|
| Resumen del director (`/director`) | ✔ | | | |
| Notas de estudiantes, solo lectura (`/director/notas`) | ✔ | | | |
| Configuración y restablecer datos | ✔ | | | |
| Alumnos no regulares, bitácora, reportes y búsqueda | ✔ | ✔ | | |
| Panel de secretaría | | ✔ | | |
| Panel del profesor y revisión de notas de sus cursos (`/profesor/...`) | | | ✔ | |
| Panel del alumno y registro de sus notas (`/alumno/...`) | | | | ✔ |
| Roles del sistema | Solo estos 4: director, secretaria, profesor, alumno | | | |

Flujo de notas:
1. **Alumno** registra su nota final (0–20) por curso y periodo (`2026-II`), una por curso y periodo. Queda en estado *pendiente*.
2. **Profesor** (`/profesor/notas`) revisa las notas de los cursos que tiene asignados (tabla `curso_profesor`): *valida* o *observa* (con comentario) y puede *reabrir*. No cambia el valor de la nota.
3. El alumno puede editar o eliminar una nota mientras no esté *validada*; si corrige una *observada*, vuelve a *pendiente*. Una nota *validada* queda bloqueada.
4. **Director** (`/director/notas`) solo consulta, con filtros por alumno, curso, periodo y estado de revisión.
5. **Secretaría** mantiene la gestión de matrícula (alumnos, bitácora, reportes) y no accede a las rutas de los demás roles.

Aprobatoria ≥ 14 (`Nota::APROBATORIA`). `CursoProfesorSeeder` asigna a `profesor@portal.local` todos los cursos de la malla (valor de desarrollo; se puede recortar en `curso_profesor`).

## Pruebas
    php artisan test

## Estructura
- routes/web.php — rutas agrupadas por rol
- app/Http/Middleware/EnsureRole.php — alias `role`
- app/Http/Controllers — Auth, Home, Alumno, AlumnoNota, DirectorNota, Secretaria, Profesor + los existentes
- app/Models (User, Nota), app/Policies/NotaPolicy.php
- app/Services/DataStore.php — persistencia JSON, alertas y estadísticas
- database/migrations, database/seeders
- resources/views — layouts (app, guest), auth, partials, pages/*
- public/css/app.css, public/js/app.js — estilos y comportamiento (sin npm ni CDN)
