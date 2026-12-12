# Verificación funcional del módulo

La prueba principal reproducible es `tests/Feature/GestionHorarios/javascript/flujo-completo.cjs`. Utiliza el portal oficial, inicio de sesión normal, PostgreSQL aislado, Livewire, CP-SAT real y descargas HTTP.

| Etapa | Resultado comprobable |
|---|---|
| Secretaría y contexto | Periodo, plan y sede conservados; rutas administrativas accesibles por rol. |
| Vacantes | Registro manual, importación del contrato Prematrícula, edición y recuperación. |
| Secciones | A/B independientes por sede, población equilibrada, T/P/LAB y subgrupos. |
| Asignación | Selección y deselección por arrastre; asignación docente masiva. |
| Disponibilidad | Docente elige día de Valle, pinta intervalos, guarda y recupera; Trujillo bloqueado. |
| Generación y edición | Propuesta conjunta real, modificación válida, rechazo de una incompatible, recuperación del borrador. |
| Validación y estados | Validación independiente, aprobación y publicación por dirección. |
| Consulta y exportación | Dos sedes, PDF y XLSX reales; alumno de Valle conserva su sede al solicitar Trujillo en la URL. |

La preparación de datos controlados está en `tests/Support/GestionHorarios/preparar_sedes_navegador.php --flujo`. Solo admite bases con prefijo `horarios_sedes_test_`. Las variables y comandos están en [la documentación integrada](DISTRIBUCION_DOCENTE_POR_SEDES.md). No ejecutar recreaciones de esquemas sobre una base de trabajo.

Los resultados se escriben en `output/cierre/navegador/resultados.json`; capturas y exportaciones quedan en el mismo directorio. El informe final toma los conteos reales de las ejecuciones y distingue omisiones y fallos.
