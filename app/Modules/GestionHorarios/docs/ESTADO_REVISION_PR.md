# Estado para revisión personal

Base: `df7c835ae9bd31edad0f22b7ab77a981ed430eba`. Rama: `fix/horarios-sedes-disponibilidad`. Las modificaciones permanecen en el árbol de trabajo, sin commits, push, merge ni Pull Request.

El flujo de ambas sedes utiliza propuestas enlazadas al horario institucional e integra vacantes, secciones, asignación, disponibilidad, generación, edición manual, validación, aprobación, publicación, consulta y exportación. La prueba de navegador recorre secretaría, profesor, dirección y alumno sobre PostgreSQL aislado.

Los conteos actuales se obtienen de los informes JUnit y resultados de navegador en `output/cierre`. El informe único de entrega es `output/pdf/Informe_final_Alexander.pdf`; no reutilizar los conteos de intervenciones anteriores como resultados de esta ejecución.

Se requieren tres migraciones del módulo y Python con las dependencias versionadas. La base de trabajo no se utiliza para recreaciones de esquemas. Los archivos previos sin seguimiento del usuario no se incorporan automáticamente.

Véase [documentación integrada](DISTRIBUCION_DOCENTE_POR_SEDES.md) para el alcance y las limitaciones de datos, y [revisión pendiente](REVISION_ADMINISTRATIVA_PENDIENTES_PR.md) para los criterios de entrega.
