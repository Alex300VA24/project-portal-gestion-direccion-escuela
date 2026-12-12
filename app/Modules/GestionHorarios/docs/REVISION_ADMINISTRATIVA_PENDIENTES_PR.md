# Revisión de entrega de Gestión de Horarios

La revisión personal debe comprobar los cambios desde la base `df7c835ae9bd31edad0f22b7ab77a981ed430eba`. No se han realizado operaciones de incorporación a Git.

- Revisar las tres migraciones: disponibilidad, integración académica e integridad de propuestas. El historial se conserva; la migración de integración impide una reversión destructiva automática.
- Verificar las dos correcciones explícitas del catálogo de restricciones obligatorias, sin cambio de pesos SOFT.
- Instalar Python/OR-Tools con `Engine/python/requirements.txt` y configurar el intérprete del despliegue.
- Revisar el informe final y sus conteos reales, incluyendo pruebas omitidas o fallidas si las hubiera.
- Confirmar los datos académicos antes de uso operativo: capacidades, horas curriculares, asignaciones, día de Valle y contexto de sede del alumno.
- Revisar selectivamente archivos de producción y pruebas. Las evidencias generadas permanecen en `output`, fuera del conjunto de código.

La importación de Prematrícula no aporta desglose por sede ni elecciones nominales de matrícula. El registro manual y los agregados explícitos permiten planificar sin fabricar esos datos. Los límites vigentes se describen en [planificación por sedes](DISTRIBUCION_DOCENTE_POR_SEDES.md).
