# Calidad: guía de datos para poblar el sistema

Qué información hay que cargar para que el módulo Calidad muestre gráficos y permita generar informes. Está organizada por lo que alimenta cada pantalla.

Base: esquema `calidad` (PostgreSQL). Las reglas de cálculo están en `IndicatorEngine`; las tablas, en las migraciones de `app/Modules/Calidad/Database/Migrations`.

## 1. Resumen: qué carga el sistema y qué carga usted

| Dato | ¿Quién lo carga? | Cómo |
|---|---|---|
| Marcos (UNT, ICACIT, SINEACE, EXTRA), versiones, requisitos | Ya viene en el catálogo | `php artisan module:migrate calidad` |
| Procesos, indicadores (código, nombre, fórmula visible), documentos de proceso | Ya viene en el catálogo | Misma migración |
| Periodos académicos | Otro módulo (`core.periodo_academico`) | Debe existir antes de medir |
| Cuentas y roles | Seguridad | Roles `director_escuela`, `comite_calidad`, `secretaria`, `profesor` |
| **Mediciones** | **Usted** | Pantalla del indicador |
| **Evidencias** | **Usted** | Acreditación → Evidencias |
| **Vínculos requisito–evidencia / indicador** | **Usted** | Ficha del requisito |
| **Evaluación de requisitos** | **Usted (comité)** | Ficha del requisito |
| **Metas por periodo** | **Usted** | SQL (no hay pantalla) |
| **Planes y acciones de mejora** | **Usted** | SQL (no hay pantalla) |
| Responsables de proceso, comité de calidad | Usted | SQL (no hay pantalla) |

Sin lo marcado en negrita, las pantallas se abren pero los gráficos salen vacíos.

## 2. Orden recomendado de carga

1. Verificar que existe el periodo académico vigente.
2. Ejecutar la migración del catálogo y los permisos (`CalidadPermissionSeeder`).
3. Completar las fichas de indicadores (variables, fórmula validada, meta).
4. Registrar mediciones del periodo.
5. Cargar evidencias y vincularlas a requisitos.
6. Proponer y aprobar vínculos indicador–requisito.
7. Evaluar requisitos.
8. Registrar planes de mejora a partir de las brechas.

## 3. Mediciones de indicadores

Alimenta: **Indicadores** (tarjetas, donuts, barras), **detalle del indicador** (resultado y tendencia), **inicio** (barras por marco) y **brechas**.

Se registra desde el detalle del indicador. Campos:

| Campo | Obligatorio | Notas |
|---|---|---|
| Periodo | Sí | Debe existir en `core.periodo_academico` |
| Numerador | No* | Número ≥ 0 |
| Denominador | No* | Número ≥ 0 |
| Cohorte | No | Solo si el indicador "se mide por cohorte" (ej. `2021-I`) |
| Observación | No | Máx. 1000 caracteres |
| Evidencia de respaldo | No | Una evidencia ya cargada |

*Sin numerador y denominador el dato queda `sin_datos`.

El resultado **no se escribe a mano**: lo calcula el motor según el tipo de cálculo del indicador.

| Tipo de cálculo | Resultado | Estado resultante |
|---|---|---|
| `razon_porcentual` | numerador × 100 / denominador (2 decimales) | `calculado`; `observado` si el numerador supera al denominador |
| `razon` | numerador / denominador (4 decimales) | `calculado` |
| `conteo` | el numerador | `calculado` |
| `cualitativo` o `pendiente` | no se calcula | `pendiente_definicion` |
| Denominador 0 o negativo | no se calcula | `no_calculable` |
| Falta un dato | no se calcula | `sin_datos` |

Reglas útiles:

- Un dato faltante no es cero: déjelo vacío, no ponga 0.
- Una medición queda `sin_validar` hasta que alguien con permiso la valida (`validado`, `observado`).
- Se admite una medición por indicador, periodo y cohorte.
- Para que la **tendencia** se dibuje, cargue al menos 2 periodos con resultado. Con 4 a 8 la gráfica es útil.
- Los indicadores `cualitativo`/`pendiente` no producen valor: aparecerán en "Sin resultado" mientras no tengan fórmula oficial validada.

## 4. Metas

Alimenta: estado "meta alcanzada / en riesgo / no alcanzada" en tarjetas, donuts y la gráfica de tendencia (línea punteada).

Hay dos niveles, y gana el más específico:

1. **Meta del periodo** (`calidad.meta_indicador`): `id_indicador`, `id_periodo`, `valor_meta`, `umbral_minimo` (opcional), `estado_validacion`, `fuente`.
2. **Meta de referencia** (en `calidad.indicador`): `meta_referencia`, `meta_operador` (`>=`, `<=` o `=`), `meta_fuente`.

Cómo se evalúa:

- `>=`: alcanzada si valor ≥ meta. `<=`: alcanzada si valor ≤ meta. `=`: alcanzada si coincide.
- `umbral_minimo` define la zona "en riesgo": no llega a la meta pero supera el umbral.
- Sin meta, el indicador figura "sin meta" y no cuenta en los gráficos de cumplimiento.

El compendio oficial solo trae 4 metas. El resto debe definirlas el comité y registrar la fuente (acta, resolución).

## 5. Fichas de indicador (para que el dato sea validable)

Alimenta: gráfica "Definición" y el filtro "Fórmula verificada".

Por indicador conviene completar:

- `tipo_calculo` correcto (si queda `pendiente`, nunca habrá resultado).
- `formula_texto` y `unidad`.
- `estado_validacion`: `verificado`, `preliminar`, `propuesto` o `pendiente_validacion`.
- Variables (`calidad.indicador_variable`): rol (`numerador`, `denominador`, `otra`), `codigo_variable`, `definicion`, `origen_datos`, `regla_corte`.
- `frecuencia` (anual, semestral…), `responsable_rol`, `fuente_datos`, `usa_cohorte`.

## 6. Evidencias

Alimenta: **Evidencias** (donut por estado, barras por permiso/tipo), **inicio** y **brechas**.

Se carga en Acreditación → Evidencias.

| Campo | Obligatorio | Notas |
|---|---|---|
| Título | Sí | Máx. 180 caracteres |
| Archivo **o** URL | Uno de los dos | Archivo: pdf, doc, docx, xls, xlsx, csv, png, jpg, jpeg, txt; máx. 10 MB. URL: solo http/https |
| Permiso de acceso | Sí | `institucional`, `comite` o `restringido` |
| Descripción | No | Máx. 2000 caracteres |
| Fuente | No | Quién emitió el documento |
| Vigente desde / hasta | No | "hasta" no puede ser anterior a "desde" |
| Periodo | No | Recomendado: permite filtrar por periodo |
| Requisito + pertinencia + justificación | No | Si indica requisito, pertinencia (`directa`, `parcial`, `contextual`) y justificación pasan a ser obligatorias |

Después, quien tenga `calidad.validar-evidencias` la marca `validada`, `observada` o `rechazada`. Hasta entonces figura `pendiente`.

Buena práctica: una evidencia puede apoyar varios requisitos; no la suba dos veces (se guarda el hash para detectar duplicados).

## 7. Vínculos

Alimenta: **Requisitos**, **Correspondencias**, **brechas** y los modales de "Vínculos" del indicador.

- **Requisito–evidencia:** pertinencia (`directa`/`parcial`/`contextual`) + justificación. Estado de revisión: `pendiente` → `aprobada` o `rechazada`.
- **Requisito–indicador:** relación (`directa`/`parcial`/`contextual`) + justificación + fuente. Mismo flujo de revisión.

Solo los vínculos aprobados cuentan como respaldo en los informes.

## 8. Evaluación de requisitos

Alimenta: donut de cumplimiento en **Requisitos**, **inicio** y **brechas**.

La hace una persona con permiso `calidad.evaluar-requisitos`; el sistema nunca la deduce de los indicadores.

| Campo | Obligatorio |
|---|---|
| Periodo | Sí |
| Estado | Sí: `sin_evaluar`, `en_revision`, `cumple`, `cumple_parcial`, `no_cumple`, `no_aplica` |
| Sustento | Sí, salvo en `sin_evaluar` |

Se conserva el historial: la última evaluación por periodo es la vigente.

## 9. Planes y acciones de mejora (sin pantalla de captura)

Alimenta: **Mejora continua** (donut por estado, avance promedio).

Hoy se cargan por SQL o seeder.

`calidad.plan_mejora`:

| Campo | Notas |
|---|---|
| `id_periodo` | Obligatorio |
| `titulo`, `descripcion` | Obligatorios |
| Origen | Al menos uno: `id_indicador`, `id_estandar` o `id_requisito` |
| `hallazgo` | Qué brecha motivó el plan |
| `fecha_inicio` | Obligatoria; `fecha_fin` ≥ inicio |
| `estado` | Valor sugerido: `Planificado`, `En curso`, `Completado` (la vista prioriza `En curso`) |
| `id_user_responsable` | Cuenta de `public.users` |
| `verificacion_eficacia` | Cómo se comprobará que funcionó |

`calidad.accion_mejora` (varias por plan):

| Campo | Notas |
|---|---|
| `id_plan_mejora`, `descripcion` | Obligatorios |
| `fecha_limite` | Obligatoria |
| `avance_porcentaje` | 0 a 100; el avance del plan es el promedio de sus acciones |
| `estado` | `Pendiente`, `En curso`, `Completada` |
| `id_user_responsable` | Cuenta de `public.users` |

Un plan sin acciones muestra avance 0 %.

## 10. Otros datos de apoyo

- **Procesos:** `calidad.proceso` ya trae el mapa; falta `id_responsable` / `responsable_rol` si se quiere mostrar a cargo de quién está cada proceso.
- **Documentos de proceso** (`calidad.documento_proceso`): procedimientos y formatos con código único; ya cargados por el catálogo.
- **Comité de calidad** (`calidad.comite_calidad_miembro`): persona (`core.persona`), cargo, estamento, fechas. Útil para el encabezado de informes; no hay pantalla.
- **Pendientes de validación** (`calidad.pendiente_validacion`): lista de elementos del catálogo que requieren documento oficial.
- **Auditoría** (`calidad.auditoria_cambio`): se llena sola.

## 11. Mínimo para un primer informe con gráficos

Con esto cada gráfica principal ya muestra algo:

| Gráfica | Mínimo necesario |
|---|---|
| Estado del dato (donut) | 10 o más indicadores con medición del periodo |
| Definición / metas (barras) | Fichas validadas y 5 o más metas cargadas |
| Por proceso (barras) | Mediciones en indicadores de 3 o más procesos |
| Tendencia del indicador | 3 o más periodos con resultado en ese indicador |
| Evidencias (donut) | 15 o más evidencias, con mezcla de estados |
| Cumplimiento de requisitos | 1 evaluación por requisito, con sustento |
| Mejora continua | 3 o más planes con 2 o más acciones cada uno |

## 12. Calidad del dato: errores frecuentes

- Cargar 0 en vez de dejar vacío un dato que no existe.
- Registrar mediciones sin periodo válido: la validación rechaza el formulario.
- Indicadores con `tipo_calculo = pendiente`: no producirán resultado hasta tener ficha oficial.
- Subir evidencias sin vincularlas a un requisito: cuentan en "Evidencias" pero no reducen brechas.
- Dejar vínculos en `pendiente`: no suman al respaldo hasta aprobarse.
- Medir por cohorte un indicador que no la usa, o al revés: crea filas duplicadas por periodo.
- Cumplir una meta no equivale a cumplir un requisito: la evaluación del requisito es un paso humano aparte.

## 13. Permisos necesarios

| Permiso | Para qué |
|---|---|
| `calidad.registrar-mediciones` | Registrar mediciones |
| `calidad.cargar-evidencias` | Subir evidencias y vincularlas |
| `calidad.validar-evidencias` | Validar o rechazar evidencias |
| `calidad.proponer-vinculos` | Proponer vínculos |
| `calidad.aprobar-vinculos` | Aprobar o rechazar vínculos |
| `calidad.evaluar-requisitos` | Evaluar requisitos |

Roles: `director_escuela` y `comite_calidad` tienen todos; `secretaria` mide, sube evidencias y propone; `profesor` sube evidencias y propone; `alumno` solo lee.
