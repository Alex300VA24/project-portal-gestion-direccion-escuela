# Catálogo de ambientes por sede

El Panel de ambientes conserva la consulta de ocupación y añade administración independiente por sede para director y secretaría. Los estudiantes y docentes conservan la consulta de solo lectura.

- El registro crea `core.ambiente` y `gestion_horarios.ambiente_sede` en una transacción. Cada ambiente pertenece a una única sede; no se ofrece traslado entre sedes ni selección múltiple.
- Se conserva la unicidad global de código aplicada por el formulario anterior. No se altera Core ni se crean migraciones. Los tipos que se pueden registrar/editar son AULA y LAB (contrato existente). Otros tipos permanecen consultables.
- Para registros históricos sin sede, se permite recuperar por código exacto y confirmar individualmente la sede física. No se duplican, no se alteran sus datos y no se permite recuperar ambientes ya vinculados. No se presupone su ubicación real.
- La capacidad de sección procede de aulas activas de la sede; el límite académico LAB permanece en 20, respetando el aforo físico.
- No se eliminan ambientes. La desactivación conserva historial; los horarios existentes requieren revisión antes de publicar. La actualización no regenera automáticamente propuestas.
- Prematrícula todavía no identifica sede; la demanda continúa siendo manual por sede y conserva guardado diferido.

## Verificación pendiente en base aislada

1. Registrar un aula en Trujillo y un LAB en Valle, verificar asociaciones y cambio de catálogo.
2. Intentar registrar el mismo código, verificar rechazo sin duplicidad.
3. Recuperar un ambiente histórico sin sede por código, confirmar y verificar que no se altera su información.
4. Intentar editar desde otra sede y recuperar un ambiente ya vinculado: debe rechazarse.
5. Editar capacidad y desactivar un ambiente; confirmar que el dimensionamiento utiliza solamente ambientes activos de la sede.
6. Verificar permisos de profesor y estudiante y consulta de ocupación existente.

No se han asignado sedes ni creado ambientes de prueba automáticamente.

## Separación de administración y visor

El visor `gestion-horarios.panel` se conserva como pantalla de ocupación con actualización periódica. El catálogo administrativo está en `gestion-horarios.catalogo-ambientes`, protegido por los roles de dirección y secretaría, y accesible desde Planificación académica. El formulario de alta y edición utiliza un diálogo modal; la recuperación de ambientes antiguos es una acción separada. No se alteran las tablas ni el dimensionamiento. Verificar navegación con demanda pendiente, apertura/cierre del diálogo, errores de validación, registro por sede y actualización del visor en el entorno Laravel.
