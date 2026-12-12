# Integración de Prematrícula con Gestión de Horarios por sedes

## Situación actual

Prematrícula aún no asigna ni expone la sede académica del estudiante en la fuente de demanda utilizada por Gestión de Horarios. La demanda disponible se agrega por curso y periodo, sin distinguir Trujillo de Valle Jequetepeque. Por ello, no es posible distribuirla automáticamente de forma fiable entre ambas sedes. La existencia de dos registros de escuela en Core no implica que sean dos sedes.

## Comportamiento actual de la planificación

- Secretaría o Dirección selecciona el plan, periodo, sede y tipo de oferta.
- Se registra la demanda por curso en la sede seleccionada. El campo se guarda al perder el foco; 0 retira la demanda. Para repetición se requiere además el ciclo asistente.
- No se solicitan vacantes ni capacidades de sección por curso. El campo interno de vacantes se conserva por compatibilidad y se iguala a la demanda.
- El filtro por ciclo y la búsqueda son visuales: no delimitan los cursos que se dimensionan.
- La generación de secciones es explícita y considera todos los cursos con demanda guardada del plan, periodo, sede y tipo de oferta seleccionados; los registros con demanda cero permiten desactivar secciones anteriores.
- El dimensionamiento usa los ambientes activos de la sede; el aforo académico LAB es 20 como máximo y se respeta la capacidad física. La factibilidad final corresponde a CP-SAT.
- La pantalla no permite importar directamente el agregado de Prematrícula a una sede. No se duplican totales ni se asigna toda la demanda a Trujillo por defecto.

## Pendiente de integración con Prematrícula

El equipo responsable de Prematrícula debe incorporar o recuperar una referencia institucional de sede para cada estudiante/solicitud válida y exponer la demanda agregada por escuela, plan, periodo, curso y sede. Se requiere identificar también el estado oficial de cierre y una versión de la captura. Los registros sin sede deben quedar identificados para revisión, no asignarse por defecto.

Una vez disponible ese contrato, Gestión de Horarios podrá recuperar automáticamente la demanda de un periodo oficialmente cerrado, evitando duplicados, preservando los ajustes manuales y solicitando confirmación únicamente si se necesita sustituirlos. Debe verificarse que la suma por sedes coincida con el total de solicitudes válidas y que no se mezclen planes ni periodos. La recuperación automática aún no está implementada.

El servicio histórico de importación agregada y otros mecanismos de sincronización existentes no se modifican en este cambio; antes de habilitarlos para planificación por sedes se debe revisar su contrato y sus puntos de entrada. No corresponde modificar el módulo Prematrícula desde este PR sin coordinación con sus responsables.

## Criterios de aceptación

- Guardar y recuperar una demanda manual tras recargar la página.
- Mantener demandas independientes para ambas sedes y ofertas regular/repetición.
- Validar enteros no negativos y rechazar escrituras fuera del contexto académico autorizado.
- Generar secciones sin seleccionar cursos individualmente y sin que los filtros visuales excluyan demanda registrada.
- Comprobar distribución equilibrada y subgrupos LAB; detectar ausencia de ambientes compatibles.
- No importar automáticamente datos agregados sin sede ni sobrescribir ajustes existentes.
- Verificar posteriormente la integración con una captura cerrada, versionada y desglosada por sede.

## Estado de verificación

Cambio preparado sobre el código compartido del portal. Se actualizaron pruebas Livewire y de navegador; la ejecución funcional con Laravel, PostgreSQL y el navegador sigue pendiente. No requiere migraciones adicionales. No se incluyen credenciales ni datos personales.
