# Recursos académicos y cola docente institucional

- Recursos académicos: docentes, cola global y ambientes por sede.
- Planificación académica: conserva demanda diferida, secciones, asignación, disponibilidad, restricciones y generación.
- Panel de ambientes: visor de ocupación, no administración.
- Ambientes: nombre, tipo y aforo; código interno generado al crear, conservado al editar. Recuperación histórica por nombre inequívoco. No se infiere sede.
- Docentes: catálogo Core; registro con identidad institucional, sin crear cuentas ni inventar docentes.
- Prioridad: tabla institucional versionada, distinta de QA. El adaptador MotorSedes incorpora la revisión en la entrada conjunta y en la huella de propuestas. Python conserva SOFT_P01_LEXICOGRAFICA_V1 y las restricciones HARD.
- Cargar orden de referencia: correspondencia exacta normalizada con los 23 nombres documentados. Si falta un docente o hay ambigüedad, no modifica el borrador. Guardado explícito posterior. No inserta personas automáticamente.
- Prematrícula todavía no asigna sede; no se activa importación automática ni se replica demanda entre sedes.

## Instalación y pruebas

Aplicar en base aislada, ejecutar migraciones del módulo, limpiar caché. Verificar acceso de director/secretaria y rechazo de otros roles; registrar ambiente en cada sede; registrar docente real de prueba autorizado; cargar referencia y verificar persistencia; generar propuesta conjunta y revisar prioridad_docente en JSON de resultado, etapas y certificación. La factibilidad no implica certificación completa. Validar que modificar el orden cambia la huella. Probar guardado diferido al salir de demanda y visor de ocupación.

No se verificó ejecución Laravel/PostgreSQL ni la identidad real de los 23 docentes en este entorno. El código procede de la copia suministrada, no de una consulta reciente a origin/develop. No se han ejecutado operaciones Git.
