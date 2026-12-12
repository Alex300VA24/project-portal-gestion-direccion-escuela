# Contrato de generación CP-SAT

## Entrada y ejecución

`MotorSedes` construye `HORARIOS_MOTOR_V1` desde PostgreSQL, utilizando `EntradaOfertaPlanificada` cuando hay secciones propias activas. Se mantienen el adaptador Core y los escenarios históricos sin sedes. El ejecutable está versionado en `Engine/python/scripts/motor_aplicacion.py`; recibe JSON por entrada estándar y devuelve JSON por salida estándar. La instalación y ejemplos están en [Engine/python/README.md](../Engine/python/README.md).

La entrada incluye periodo, calendario, secciones, actividades, docentes, ambientes, disponibilidad, ocupaciones, restricciones, sesiones fijadas y alcance de regeneración. Las identidades son estables. La huella excluye únicamente controles de ejecución y cubre la preparación académica vigente.

Las operaciones `GENERAR_HORARIO`, `VALIDAR_HORARIO` y `REVISAR_PROPUESTA` separan resolución, validación de edición incompleta y validación completa. Un borrador puede omitir actividades, pero nunca publicar incompatibilidades. Los nombres concretos aceptados se definen en el despachador Python; no intercambiar contratos históricos sin comprobar su perfil.

## Reglas

H01–H24 mantienen sus significados y las restricciones HARD. H24 exige habilitación de Valle, exactamente un día elegido y disponibilidad explícita; impide Trujillo ese día y Valle en los demás. Se comprueban docentes, ambientes, secciones/cohortes, capacidades y cobertura horaria. Los bloqueos `BLOQUEO_SEMANAL_V1` se traducen por periodo, ciclo, docente o ambiente. Una restricción activa no traducible provoca error.

Las sesiones fijadas se incluyen en regeneraciones; los cambios parciales se guardan como borrador. Las actividades compartidas agregadas usan `POBLACION_COMPARTIDA_AGREGADA_V1`, con participantes y población por sección, sin inventar estudiantes. La repetición conserva el ciclo asistente. El contrato histórico de padrones nominales y particiones explícitas continúa disponible.

La migración de integridad corrige expresamente `R-DISPONIBILIDAD` y `R-HORAS` a DURA; no cambia pesos de preferencias. Las duraciones deben corresponder a los bloques configurados y no se redondean horas curriculares.

## Resultado y persistencia

| Estado | Tratamiento |
|---|---|
| OPTIMAL | Propuesta factible con optimalidad demostrada para el modelo. |
| FEASIBLE | Propuesta factible sin demostración de optimalidad. |
| INFEASIBLE | Configuración incompatible; mostrar diagnóstico. |
| UNKNOWN | Sin determinación dentro del límite; no presentarlo como inviabilidad. |

Los errores de entrada o infraestructura se distinguen de la inviabilidad. Solo se conservan propuestas generadas tras validar su salida independientemente. `propuesta_sedes.id_horario` enlaza el horario institucional y sus revisiones preservan el historial. Antes de aprobar y publicar se contrasta la preparación vigente y se valida nuevamente; los disparadores institucionales comprueban transiciones y huella.

El flujo completo, esquema, instalación, pruebas y límites están en [planificación por sedes](DISTRIBUCION_DOCENTE_POR_SEDES.md).
