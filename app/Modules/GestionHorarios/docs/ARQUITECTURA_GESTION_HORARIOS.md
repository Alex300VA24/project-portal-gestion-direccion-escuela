# Arquitectura de Gestión de Horarios

El módulo utiliza Laravel, Livewire, PostgreSQL y Python/OR-Tools. La administración comparte un único recorrido: demanda y vacantes, secciones, asignaciones, disponibilidad, ambientes, restricciones, propuestas, validación, aprobación, publicación y consulta.

| Capa | Responsabilidad |
|---|---|
| `GestionAcademica` y vistas existentes | Contexto, tabla editable, selección múltiple, editor semanal y estados. |
| `PrepararOfertaSedes` | Demanda manual/importada, dimensionamiento equilibrado, T/P/LAB, repetición, actividades compartidas y asignaciones masivas. |
| `PlanificacionSedes` | Calendario y disponibilidad por docente, periodo y sede; H24. |
| `EntradaOfertaPlanificada` / `MotorSedes` | Captura de preparación vigente y ejecución del contrato del motor. |
| `PropuestasHorarios` | Identidad institucional, revisiones, edición, validación y transiciones. |
| `PresentacionPropuesta` / `ExportacionHorarios` | Consulta y formatos PDF/Excel existentes a partir de datos guardados. |
| `ContextoAcademicoHorarios` | Escuela de Informática y planes reales de Core. |

Las secciones propias tienen UUID y unicidad por periodo, curso-plan, sede, código y tipo. No se modifica la unicidad de Core. Las entidades docente y ambiente mantienen su identidad institucional.

Cada propuesta conjunta tiene un enlace único y obligatorio a `gestion_horarios.horario`. Los estados y disparadores institucionales siguen gobernando el ciclo de vida. Las instantáneas y revisiones conservan el historial; editar una publicación exige duplicarla. Los lectores históricos pueden seguir utilizando el contrato de secciones Core.

El motor y el validador independiente aplican H24, disponibilidad, cruces, aforos, horas, actividades compartidas y sesiones fijadas. La huella de la preparación obliga a revalidar ante cambios académicos. La publicación nunca se actualiza automáticamente.

Los servicios anteriores de lectura parcial se mantienen para sus consumidores históricos; no constituyen otro circuito de publicación. La integración actual y las migraciones se detallan en [planificación por sedes](DISTRIBUCION_DOCENTE_POR_SEDES.md).
