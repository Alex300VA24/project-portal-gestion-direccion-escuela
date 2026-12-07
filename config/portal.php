<?php

use App\Modules\GestionMatriculas\Support\Paneles;

return [
    'name' => 'Portal de Gestión de Dirección de Escuela',
    'institution' => 'Universidad Nacional de Trujillo',

    // Imágenes opcionales. Sin escudo, la marca compartida muestra el sello «UNT».
    // La fotografía de la Escuela se activa sola al copiar el archivo en public/img/identidad/.
    'images' => [
        'escudo' => 'img/identidad/escudo-unt.png',
        'escuela' => collect(['img/identidad/escuela.webp', 'img/identidad/escuela.jpg', 'img/identidad/escuela.png', 'img/edificio-informatica.png'])
            ->first(fn (string $file) => is_file(public_path($file))),
        'entrada' => 'img/entrada-unt.png',
        // Edificio de la Escuela en las pantallas de acceso y de carga.
        'acceso' => 'img/identidad/edificio-login.webp',
        'usuario_por_defecto' => null,
    ],

    // TODO: completar con los datos reales de la Dirección de Escuela.
    'contact' => [
        'email' => '[correo de la Dirección de Escuela]',
        'phone' => '[Teléfono o anexo]',
        'location' => '[Ubicación de la oficina]',
        'support' => '[correo de soporte]',
    ],

    'areas' => [
        'academica' => ['name' => 'Gestión académica', 'icon' => 'M3 21h18M5 21V10M19 21V10M9 21v-6h6v6M2 10l10-6 10 6'],
        'estudiantes' => ['name' => 'Estudiantes', 'icon' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0'],
        'investigacion' => ['name' => 'Investigación', 'icon' => 'M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.7 3h10.6a2 2 0 0 0 1.7-3l-5-9V3M7.5 15h9'],
        'calidad' => ['name' => 'Calidad', 'icon' => 'M12 3l7 3v5c0 4.5-3 8.2-7 9.5C8 19.2 5 15.5 5 11V6l7-3zM9 12l2 2 4-4'],
    ],

    // Catálogo de los 11 módulos. `route` es el nombre de ruta real de la pantalla de entrada.
    'modules' => [
        'CAL' => ['schema' => 'calidad', 'name' => 'Calidad', 'desc' => 'Procesos, indicadores, evidencias y mejora continua.', 'area' => 'calidad', 'route' => 'calidad.home',
            'icon' => 'M12 3l7 3v5c0 4.5-3 8.2-7 9.5C8 19.2 5 15.5 5 11V6l7-3zM9 12l2 2 4-4'],
        'PMA' => ['schema' => 'prematricula', 'name' => 'Pre Matrícula', 'desc' => 'Solicitudes y planificación de la matrícula.', 'area' => 'academica', 'route' => 'pre-matricula.index',
            'icon' => 'M9 4h6v3H9zM9 5H6a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1h-3M9 12h6M9 16h4'],
        'BIE' => ['schema' => 'bienestar', 'name' => 'Bienestar', 'desc' => 'Atención, servicios y acompañamiento.', 'area' => 'estudiantes', 'route' => 'bienestar.index',
            'icon' => 'M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10zM8.5 11h2l1-2 1.5 4 1-2h1.5'],
        'INV' => ['schema' => 'investigacion_formativa', 'name' => 'Investigación Formativa', 'desc' => 'Proyectos, líneas y competencias de investigación.', 'area' => 'investigacion', 'route' => 'investigacion-formativa.index',
            'icon' => 'M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.7 3h10.6a2 2 0 0 0 1.7-3l-5-9V3M7.5 15h9'],
        'SES' => ['schema' => 'seguimiento_estudiante', 'name' => 'Seguimiento al Estudiante', 'desc' => 'Tutoría, alertas y avance académico.', 'area' => 'estudiantes', 'route' => 'seguimiento-estudiante.index',
            'icon' => 'M4 20h16M5 16l4-4 3 3 6-6M14 9h4v4'],
        'HOR' => ['schema' => 'gestion_horarios', 'name' => 'Gestión de Horarios', 'desc' => 'Oferta, disponibilidad y programación académica.', 'area' => 'academica', 'route' => 'gestion-horarios.index',
            'icon' => 'M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2zM8 3v4M16 3v4M3 10h18M12 13v3l2 1.5'],
        'COT' => ['schema' => 'cotecu', 'name' => 'COTECU', 'desc' => 'Planes de estudio y seguimiento de la gestión curricular.', 'area' => 'academica', 'route' => 'cotecu.index',
            'icon' => 'M12 3l9 4.5-9 4.5-9-4.5zM3 12l9 4.5 9-4.5M3 16.5l9 4.5 9-4.5'],
        'PRA' => ['schema' => 'gestion_practicas', 'name' => 'Gestión de Prácticas', 'desc' => 'Prácticas preprofesionales y convenios.', 'area' => 'estudiantes', 'route' => 'gestion-practicas.index',
            'icon' => 'M5 7h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2zM9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18'],
        'TES' => ['schema' => 'tesis', 'name' => 'Tesis y Proyecto de Tesis', 'desc' => 'Registro, revisión y seguimiento de proyectos hasta la sustentación.', 'area' => 'investigacion', 'route' => 'tesis-proyecto-tesis.index',
            'icon' => 'M3 5h6a3 3 0 0 1 3 3v12a2 2 0 0 0-2-2H3zM21 5h-6a3 3 0 0 0-3 3v12a2 2 0 0 1 2-2h7z'],
        'MAT' => ['schema' => 'gestion_matriculas', 'name' => 'Matrícula no Regular', 'desc' => 'Matrícula no regular e historial académico.', 'area' => 'academica', 'route' => 'gestion-matriculas.index',
            'role_routes' => Paneles::RUTAS,
            'icon' => 'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M9 13h6M9 17h6'],
        'EGR' => ['schema' => 'seguimiento_egresado', 'name' => 'Seguimiento al Egresado', 'desc' => 'Trayectoria y empleabilidad del egresado.', 'area' => 'estudiantes', 'route' => 'seguimiento-egresado.index',
            'icon' => 'M2 9l10-5 10 5-10 5-10-5zM6 11v5c3 2 9 2 12 0v-5M22 9v6'],
    ],

    // Supuesto del prototipo: confirmar con la Dirección de Escuela.
    // Esta lista decide qué muestra el menú y a qué módulos se puede entrar por URL
    // (App\Http\Middleware\EnsureModuleAccess).
    // Clave = nombre real del rol (Spatie). El primer módulo es el «módulo principal».
    'roles' => [
        'director_escuela' => ['label' => 'Director de Escuela', 'modules' => ['CAL', 'PMA', 'BIE', 'INV', 'SES', 'HOR', 'COT', 'PRA', 'TES', 'MAT', 'EGR']],
        'profesor' => ['label' => 'Docente', 'modules' => ['SES', 'INV', 'TES', 'HOR', 'CAL', 'COT', 'MAT', 'BIE']],
        'alumno' => ['label' => 'Estudiante', 'modules' => ['MAT', 'PMA', 'TES', 'PRA', 'BIE', 'SES', 'INV', 'HOR', 'CAL']],
        // TODO: rol existente en el sistema que el prototipo no definía; confirmar sus módulos.
        'secretaria' => ['label' => 'Secretaría', 'modules' => ['PMA', 'MAT', 'HOR', 'COT', 'BIE', 'SES', 'TES', 'INV', 'CAL', 'EGR']],
        // Roles que siembran los módulos. Sin entrada aquí, rolesFor() los descarta y la
        // cuenta entra al portal sin rol activo ni módulos.
        'comite_calidad' => ['label' => 'Comité de Calidad', 'modules' => ['CAL', 'EGR']],
        'director_cotecu' => ['label' => 'Director de COTECU', 'modules' => ['COT']],
        'bienestar' => ['label' => 'Personal de Bienestar', 'modules' => ['BIE']],
        'practicas_administrador' => ['label' => 'Administrador de Prácticas', 'modules' => ['PRA']],
        'practicas_supervisor' => ['label' => 'Supervisor de Prácticas', 'modules' => ['PRA']],
        'practicas_estudiante' => ['label' => 'Practicante', 'modules' => ['PRA']],
        'practicas_empresa' => ['label' => 'Empresa de Prácticas', 'modules' => ['PRA']],
    ],

    // Perfiles que muestra la pestaña «El portal» de la landing.
    'profiles' => [
        ['label' => 'Dirección', 'desc' => 'Supervisa la gestión completa de la escuela con acceso a los once módulos.', 'modules' => ['CAL', 'PMA', 'BIE', 'INV', 'SES', 'HOR', 'COT', 'PRA', 'TES', 'MAT', 'EGR']],
        ['label' => 'Docentes', 'desc' => 'Tutoría, investigación, tesis, horarios y calidad en un mismo lugar.', 'modules' => ['SES', 'INV', 'TES', 'HOR', 'CAL']],
        ['label' => 'Estudiantes', 'desc' => 'Matrícula, tesis, prácticas y bienestar con una sola cuenta.', 'modules' => ['MAT', 'PMA', 'TES', 'PRA', 'BIE']],
        ['label' => 'Comités', 'desc' => 'Calidad, seguimiento del egresado y coordinación curricular.', 'modules' => ['CAL', 'EGR', 'COT']],
        ['label' => 'Egresados', 'desc' => 'Seguimiento de trayectoria y empleabilidad.', 'modules' => ['EGR']],
    ],
];
