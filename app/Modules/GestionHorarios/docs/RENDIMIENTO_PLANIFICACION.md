# Rendimiento de planificación académica

## Cambios

- Los filtros por ciclo y búsqueda de demanda se ejecutan en Alpine, sin petición Livewire. Se reinician al cambiar plan, periodo, sede o tipo de oferta.
- El componente consulta únicamente los conjuntos de datos necesarios para la etapa activa. No consulta propuestas, secciones ni actividades durante el render de demanda.
- Las listas de docentes y secciones se indexan por ID para evitar búsquedas lineales repetidas al mostrar actividades.
- El dimensionamiento consulta los aforos de aula y laboratorio una vez por operación y obtiene las actividades existentes por sección en una consulta. Conserva la transacción, los límites de aforo y la protección de asignaciones docentes.
- La edición de demanda mantiene un borrador local y no envía solicitudes por campo. Al confirmar el dimensionamiento, cambiar de etapa, plan, periodo, sede o tipo de oferta, o seguir un enlace interno normal, se guarda el lote antes de continuar. El servicio conserva la transacción y el control de versiones. Si el guardado falla, se conserva el borrador y no se cambia el contexto. Al cerrar o recargar la página con cambios pendientes, el navegador solicita confirmación; no se garantiza persistencia al forzar la salida.

## Verificación pendiente en PostgreSQL y navegador

1. Usar exclusivamente la base aislada de validación con QA-INF-2018.
2. En DevTools > Network, filtrar `update`: buscar por nombre y cambiar el ciclo no deben producir solicitudes Livewire.
3. Cambiar varias demandas y salir de los campos: no debe haber solicitudes. Cambiar de etapa o sede y comprobar que se envía un lote antes de navegar y que persiste en el contexto anterior. Probar repetición, errores de validación, enlaces internos y aviso al recargar.
4. Abrir/cancelar el modal sin solicitudes; confirmar, comprobar primero el guardado del lote y después el dimensionamiento. Revisar secciones, población y grupos LAB.
5. Revisar las etapas de asignación, disponibilidad, restricciones y propuestas; comprobar que conservan los datos esperados.
6. Medir varias repeticiones de las mismas operaciones antes y después; registrar mediana, rango, cantidad de solicitudes y consultas. No se han medido tiempos reales en este entorno.
7. Ejecutar FlujoAcademicoSedesTest en una base de fixtures con prefijo `horarios_sedes_test_`, nunca en la base institucional ni en la copia de trabajo con malla. Se añade una prueba que comprueba que el guardado de demanda no consulta las tablas de propuestas, actividades y secciones planificadas.

## Fuera del alcance

No se introduce procesamiento de CP-SAT mediante colas. El guardado diferido requiere pruebas adicionales de navegación, persistencia y concurrencia en el navegador real. No se modifican Prematrícula, las restricciones HARD/SOFT, H24 ni las reglas de autorización. No se garantiza una reducción de tiempo concreta hasta medir el portal instalado.
