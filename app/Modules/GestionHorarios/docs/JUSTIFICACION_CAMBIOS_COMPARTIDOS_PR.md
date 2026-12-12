# Cambios compartidos y compatibilidad

La intervención concentra la lógica académica en Gestión de Horarios. No modifica la unicidad de `core.seccion`, la identidad institucional de docentes ni los controles generales de acceso del portal.

`IntegracionHorariosServiceProvider` registra los adaptadores académicos que consumen datos existentes. La configuración conserva el contrato de demanda de Prematrícula. Los componentes y rutas mantienen los roles funcionales de cada tarea.

`resources/js/app.js` carga la selección múltiple reutilizable, sin añadir una biblioteca. Las vistas utilizan los componentes y estilos existentes; no se modifica el diseño general.

Las nuevas migraciones pertenecen al esquema del módulo y enlazan autores con usuarios reales del portal. La integración conserva los disparadores y estados institucionales, y agrega protección del historial. La validación histórica sigue disponible para horarios que no son conjuntos.

No se cambian Dockerfile, composer.json ni composer.lock durante este cierre. Las dependencias adicionales del motor están declaradas en `Engine/python/requirements.txt`. El proyecto de referencia se consulta sin modificarlo.

Consulte el diff antes de incorporar cambios. Las evidencias y archivos temporales de ejecución no forman parte del código productivo.
