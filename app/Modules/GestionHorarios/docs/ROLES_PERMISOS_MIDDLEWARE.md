# Roles y rutas de Gestión de Horarios

| Entrada | Control del portal | Función |
|---|---|---|
| Portada y catálogo público | Rutas públicas existentes | Navegación y metadatos publicados. |
| Administración | `auth:web`, rol `director_escuela|secretaria` | Vacantes hasta validación y exportación. |
| Aprobar, publicar, archivar | Rol `director_escuela`, comprobado también en servidor | Transiciones del horario institucional. |
| Mi disponibilidad y horario | Sesión y rol profesor | Identidad docente guardada, sin parámetros de otro docente. |
| Consulta de publicados | Sesión del portal | Solo versiones PUBLICADO; sede y plan del estudiante prevalecen sobre la URL. |

Los componentes Livewire comprueban los roles funcionales también al recibir acciones POST. La ruta inicial por sí sola no protege una actualización Livewire posterior. Las comprobaciones generales de sesión y roles del portal se conservan sin modificar otros módulos.

Los servicios restringen los planes a la Escuela de Ingeniería Informática existente en Core. No consultan proveedores de permisos o vinculaciones adicionales de escuela. Los datos del calendario, sedes, recursos y disponibilidad son reglas académicas y se comprueban independientemente de los roles.

Véase [acceso del portal](ACCESO_POR_ROL_SIN_ADSCRIPCION.md) y [flujo integrado](DISTRIBUCION_DOCENTE_POR_SEDES.md).
