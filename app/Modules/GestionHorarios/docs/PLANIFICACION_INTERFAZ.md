# Planificación académica: asignación y disponibilidad

- Asignación por curso, sección y actividad desde un panel maestro-detalle. Se reutiliza el servicio de asignación, incluyendo la habilitación de Valle y las actividades compartidas.
- Copia y selección para compartir actividades siguen disponibles como operaciones avanzadas.
- Disponibilidad integrada: muestra por defecto docentes con carga del periodo en planes de la escuela. El filtro adicional permite habilitar docentes sin carga antes de asignarlos a Valle. Este filtro usa el catálogo Core activo; no acredita adscripción docente por sí mismo.
- Calendario trasladado a Periodos académicos, al seleccionar un periodo. Las horas de receso se eligen en intervalos enteros; los bloques existentes deben ser compatibles. No se modifican bloques históricos automáticamente.
- Cargas mostradas en horas y minutos; no se modifica su cálculo para el motor.

## Verificación pendiente en Laravel

Probar asignación por cada alcance, retiro, actividades compartidas, error de habilitación Valle, cambio de contexto, selección de periodo, calendario incompatible, disponibilidad sin carga, responsive y conservación de borrador de demanda. La sintaxis PHP se comprobó en el entorno de preparación; no se ejecutó Laravel/PostgreSQL.
