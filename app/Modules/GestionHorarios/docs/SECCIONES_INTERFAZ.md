# Consulta de secciones y estados vacíos

- Secciones y grupos: una fila por curso y tipo de oferta; filtros locales; edición individual y cantidad de grupos LAB. El total representa inscripciones estimadas, no alumnos únicos.
- Asignación docente: conserva selección masiva, arrastre, copia y agrupación de actividades.
- Sin secciones en la sede y plan elegidos: un único estado vacío, con acceso a demanda.
- Sin docentes, cola, actividades, cursos o propuestas: mensaje contextual. El catálogo de ambientes ya tiene estado vacío.

## Validación manual pendiente

1. Generar secciones en Trujillo con demanda positiva: comprobar A/B, población y LAB.
2. Filtrar por ciclo y nombre sin peticiones Livewire.
3. Editar una sección y comprobar persistencia.
4. Cambiar a una sede sin secciones: no deben aparecer tablas de secciones ni actividades, ni acciones de asignación.
5. Volver a Trujillo y entrar en Asignación docente: comprobar selección múltiple, asignación, copia y actividades compartidas.
6. Verificar otro plan del mismo periodo sin secciones.
7. Comprobar estados vacíos de los catálogos.

No se modifican las reglas del solver ni las migraciones. La ejecución completa de Laravel y PostgreSQL está pendiente.
