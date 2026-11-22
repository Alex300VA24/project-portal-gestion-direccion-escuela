# Calidad y acreditación: Calidad UNT, ICACIT y SINEACE

Este documento describe cómo el módulo `calidad` separa tres marcos de evaluación para la Escuela Profesional de Ingeniería Informática de la UNT, qué datos son oficiales, cuáles son preliminares y qué falta validar. Convenciones de ramas y commits: [PC-Convenciones-Git.md](PC-Convenciones-Git.md). Guía general de módulos: [../GUIA_MODULOS.md](../GUIA_MODULOS.md).

## 1. Principios

- Tres marcos independientes: **Calidad UNT** (institucional), **ICACIT** y **SINEACE** (acreditación). Un indicador originalmente UNT nunca se presenta como indicador de ICACIT o SINEACE.
- El compendio UNT tiene **29 indicadores** (págs. 7–9), no 28. Los 29 códigos se conservan sin reasignar.
- La matriz de acreditación es **preliminar**. No se inventan requisitos, fórmulas, metas ni evidencias. Lo que el documento primario no entrega queda en `NULL` o `pendiente_validacion` y se registra en `calidad.pendiente_validacion` con el documento exacto que falta.
- Se separan cinco conceptos: `requisito`, `indicador`, `medicion`, `evidencia` y `evaluacion_requisito`. Un estándar no es un indicador y una fórmula no reemplaza una evidencia ni un juicio evaluador.
- **Nunca se declara acreditación.** La interfaz muestra cobertura de catálogo, evidencias y evaluaciones registradas; no existe un porcentaje de acreditación.

## 2. Fuentes y estado de verificación

| Catálogo | Fuente | Estado | Qué falta |
|---|---|---|---|
| 29 indicadores UNT (código, nombre, frecuencia) | *Compendio de Funciones, Procedimientos e Indicadores del Directorado de Escuela Profesional*, págs. 7–9 | Códigos y nombres transcritos | El PDF **corta las fórmulas** (`(N° de sílabos visados / ...`) y casi todas las metas. Se guarda el texto visible y las fórmulas quedan `pendiente_validacion`. |
| Metas UNT | Mismo compendio | Solo 4 visibles: `I-M01.01-DPA-004` ≥ 80, `M01.01.04.01-FI-001` ≥ 70, `M01.01.04.02-FI-001` ≥ 65, `M01.01.04.02-FI-002` ≥ 80 | Metas del resto y de las que aparecen como `Meta:…` truncadas. |
| Procesos, procedimientos y formatos UNT | Mismo compendio, secciones 2–4 | Parcial | La columna «Proceso / Macroproceso» está truncada; códigos y nombres se completaron desde el prefijo del indicador y los encabezados. Confirmar con el mapa institucional. La clasificación estratégico/misional/soporte no figura en el documento y no se muestra. |
| ICACIT: 9 criterios, 11 atributos AG-I01…AG-I11, 4 exigencias P-I01…P-I04 | Hojas de la matriz de trabajo (`catalogo_inicial.json`) | Preliminar | Cuestionario de autoestudio 2027 y adendas de julio 2026. Confirmar el comité evaluador (Ingeniería o Computación). |
| SINEACE: 10 estándares E1…E10 | Matriz de trabajo (segunda edición 2026, modelo universitario) | Preliminar, solo resumen | 53 criterios, 52 evidencias y 29 indicadores oficiales: no están cargados. |
| 12 indicadores propuestos `EXT-01`…`EXT-12` | Hoja «Indicadores EXTRA» de la matriz | Propuesto, no oficial | Aprobación del comité, umbrales y rúbricas locales. |
| Correspondencias indicador–requisito (116) | Matriz | Cargadas como relación `contextual`, revisión `pendiente` | Aprobación humana y, si corresponde, cambio de nivel a `parcial` o `directa`. |

`app/Modules/Calidad/Database/Catalog/catalogo_inicial.json` es la semilla auxiliar extraída de la matriz Excel; no es normativa certificada. Las URLs oficiales de referencia (ICACIT, adendas, SINEACE) están en `MatrizCatalog`.

## 3. Modelo de datos (esquema `calidad`)

Tablas originales conservadas: `proceso`, `indicador`, `meta_indicador`, `medicion_indicador`, `modelo_acreditacion`, `dimension_acreditacion`, `estandar`, `indicador_estandar`, `evidencia`, `plan_mejora`, `accion_mejora`, `comite_calidad_miembro`, y la función `calcular_valor_indicador`.

Tablas nuevas (migración `2026_11_16_100000_create_calidad_marcos_y_trazabilidad`):

| Tabla | Propósito |
|---|---|
| `marco_calidad` | `UNT`, `ICACIT`, `SINEACE`, `EXTRA`. |
| `version_marco` | Edición/ciclo, norma, URL, estado de verificación y alcance esperado (p. ej. `{"criterios":53}`). |
| `requisito` | Jerarquía de criterios, estándares y atributos. Único por `(versión, código)`, así `E1` de dos marcos no colisiona. |
| `indicador_version` | Versión de cálculo: tipo, fórmula verificada (`formula_texto`) y texto parcial visible. |
| `indicador_variable` | Variables (numerador, denominador) y su origen. |
| `requisito_indicador` | N:M con nivel `directa/parcial/contextual`, justificación, fuente, estado de revisión y autores. |
| `evidencia_acreditacion` | Archivo privado (con SHA-256) o enlace, vigencia, estado de validación y nivel de acceso. |
| `requisito_evidencia` | N:M evidencia–requisito con pertinencia, justificación y aprobación. |
| `evaluacion_requisito` | Historial append-only de evaluaciones humanas por periodo. |
| `documento_proceso` | Procedimientos y formatos del compendio asociados a cada proceso. |
| `pendiente_validacion` | Documentos oficiales que faltan, por marco y prioridad. |
| `auditoria_cambio` | Quién cambió qué (antes/después, IP). |

Migración `2026_11_16_100100_alter_calidad_para_marcos` (aditiva, reversible): `proceso` e `indicador` ganan marco, versión, rol responsable y estado de validación; `fórmula`, `objetivo`, `sentido`, `frecuencia`, `id_proceso` e `id_responsable` pasan a admitir `NULL`; `medicion_indicador` gana cohorte, valor calculado, estado del dato, versión de cálculo y actor, y su unicidad pasa a `(indicador, periodo, cohorte)`; `plan_mejora` puede vincularse a un requisito.

Migración `2026_11_16_100200_seed_calidad_catalogos`: siembra catálogos y permisos. Es idempotente (solo inserta lo que falta, nunca pisa validaciones humanas). Su `down()` se niega a borrar si hay mediciones, evaluaciones o vínculos cargados por personas.

**Actores.** El acceso usa `public.users` (Breeze + Spatie). Las tablas originales referencian `seguridad.usuario`, que hoy no se alimenta desde el login. Por eso las columnas nuevas de actor referencian `public.users`. Mientras esa unificación no se defina, `proceso.id_responsable` e `indicador.id_responsable` quedan vacíos y se usa `responsable_rol` («Director(a) de Escuela Profesional…», según el compendio).

**Evidencias.** `calidad.evidencia` (original) exige `comun.archivo` y `seguridad.usuario`; no se usa para el flujo nuevo. Los archivos nuevos van a `storage/app/private/calidad/evidencias/` con nombre aleatorio.

## 4. Motor de indicadores

`IndicatorEngine` (puro, sin base de datos):

- Sin numerador o denominador: `sin_datos`. Nunca se convierte en 0.
- Denominador ≤ 0: `no_calculable`.
- Numerador mayor que el denominador en porcentajes: `observado`.
- Redondeo estable (mitad hacia arriba): 2 decimales en porcentajes, 4 en razones simples.
- Tipos `cualitativo` y `pendiente` no se automatizan (`pendiente_definicion`).
- Comparar con la meta produce «Meta alcanzada / en riesgo / no alcanzada». Es desempeño frente a la meta, **no cumplimiento del requisito**.

Cada medición guarda la versión de cálculo, origen del dato, estado (`sin_validar` → `validado`/`observado`) y su autor. No existe doble medición para el mismo indicador, periodo y cohorte: registrar de nuevo corrige la existente y queda auditado.

## 5. Permisos (Spatie)

La lectura sigue abierta a toda cuenta verificada. La escritura requiere permiso:

| Permiso | director_escuela | comite_calidad | secretaria | profesor | alumno |
|---|:-:|:-:|:-:|:-:|:-:|
| `calidad.registrar-mediciones` | ✔ | ✔ | ✔ | | |
| `calidad.cargar-evidencias` | ✔ | ✔ | ✔ | ✔ | |
| `calidad.proponer-vinculos` | ✔ | ✔ | ✔ | ✔ | |
| `calidad.validar-evidencias` | ✔ | ✔ | | | |
| `calidad.aprobar-vinculos` | ✔ | ✔ | | | |
| `calidad.evaluar-requisitos` | ✔ | ✔ | | | |

`comite_calidad` es un rol nuevo; se crea con la migración de semillas. Las evidencias tienen nivel `institucional`, `comite` o `restringido` y la descarga lo verifica en el servidor.

Reglas de negocio verificadas por pruebas: «Cumple» y «Cumple parcialmente» exigen sustento y al menos una evidencia validada, vigente y con vínculo aprobado; rechazar un vínculo o una evidencia exige motivo; los archivos duplicados (mismo hash) y los formatos no permitidos se rechazan.

## 6. Rutas

Prefijo `/calidad`, middleware `auth` y `verified`.

| Ruta | Nombre | Contenido |
|---|---|---|
| `GET /home` | `calidad.home` | Inicio: alcance, periodo, resumen por marco, estado de carga, evidencias, brechas, avisos normativos y últimas mediciones. |
| `GET /mapa-procesos` | `calidad.process-map` | Redirige a Calidad UNT (compatibilidad). |
| `GET /mapa-procesos/{unt\|icacit\|sineace}` | `calidad.process-map.show` | Un mapa por marco, con búsqueda y filtro por estado. |
| `GET /mapa-procesos/unt/procesos/{id}` | `calidad.process-map.process` | Detalle de proceso. |
| `GET /mapa-procesos/correspondencias` | `calidad.process-map.crosswalk` | Comparador transversal indicador × requisito. |
| `GET /indicadores` | `calidad.indicators` | Redirige a Calidad UNT (compatibilidad). |
| `GET /indicadores/{unt\|icacit\|sineace\|extras}` | `calidad.indicators.framework` | Pestañas por marco, con filtros. |
| `GET /indicadores/detalle/{id}` | `calidad.indicators.show` | Ficha técnica, variables, historial, vínculos. |
| `POST /indicadores/detalle/{id}/mediciones` | `calidad.indicators.measurements.store` | Registrar o corregir una medición. |
| `POST /mediciones/{id}/validacion` | `calidad.measurements.validate` | Validar u observar el dato. |
| `GET /acreditacion/requisitos`, `/{id}` | `calidad.requirements*` | Lista y ficha de requisito. |
| `POST /acreditacion/requisitos/{id}/evaluaciones` | `calidad.requirements.evaluate` | Evaluación humana. |
| `POST /acreditacion/requisitos/{id}/vinculos-indicador`, `POST /acreditacion/vinculos-indicador/{id}/revision` | | Proponer y revisar vínculos con indicadores. |
| `POST /acreditacion/requisitos/{id}/vinculos-evidencia`, `POST /acreditacion/vinculos-evidencia/{id}/revision` | | Vincular y revisar evidencias. |
| `GET/POST /acreditacion/evidencias`, `GET …/{id}/descargar`, `POST …/{id}/validacion` | `calidad.evidences*` | Repositorio, carga, descarga controlada y validación. |
| `GET /acreditacion/brechas` | `calidad.gaps` | Brechas y documentos oficiales pendientes. |
| `GET /mejora-continua` | `calidad.improvements` | Planes y acciones de mejora. |

El periodo elegido (`?periodo=`) se recuerda en la sesión. El programa es único (Ingeniería Informática UNT).

## 7. Cómo ejecutar

```bash
php artisan module:migrate calidad        # crea tablas y siembra catálogos (idempotente)
npm run build                             # estilos del módulo
php artisan serve
```

Con Docker: `docker compose up -d --build app` y luego `docker compose exec app php artisan module:migrate calidad`.

Cuentas de desarrollo (`php artisan db:seed`): `director@portal.local`, `secretaria@portal.local`, `profesor@portal.local`, `alumno@portal.local`. Las mediciones y evaluaciones requieren un periodo en `core.periodo_academico`.

Revertir: `php artisan migrate:rollback --path=app/Modules/Calidad/Database/Migrations --realpath --batch=<n>`. La siembra no se revierte si ya hay datos cargados por personas.

## 8. Pruebas

```bash
php artisan test tests/Unit/Calidad                                   # motor y catálogos (no requieren BD)
DB_CONNECTION=pgsql php artisan test tests/Feature/Calidad            # requiere PostgreSQL migrado
php artisan test tests/Unit/ModuleStructureTest.php                   # aislamiento entre módulos
```

Las pruebas de `Feature/Calidad` se omiten en SQLite y corren dentro de una transacción que se revierte. No ejecute suites con `RefreshDatabase` contra la base modular.

## 9. Pendientes de validación

1. Fichas técnicas oficiales de los 29 indicadores UNT: fórmulas completas, definición de variables y metas faltantes. Hasta entonces los resultados quedan «sin validar».
2. Mapa institucional UNT: nombres y códigos completos de procesos y su clasificación.
3. Anexo técnico SINEACE 2026: 53 criterios, 52 evidencias y 29 indicadores oficiales.
4. Cuestionario de autoestudio ICACIT 2027 y adendas; asignación del comité evaluador a Ingeniería Informática UNT.
5. Documento oficial de la situación de acreditación vigente de la escuela. No se infiere de la frase «Con Modelo ICACIT».
6. Revisión humana de las 116 correspondencias propuestas.
7. Unificar `public.users` con `seguridad.usuario` para asignar responsables nominales.
8. Integración automática de fuentes (SGA y módulos como Seguimiento al Egresado): hoy las mediciones se registran manualmente; `fuente_datos` solo sugiere el módulo origen. Está pendiente definir contratos con cada módulo (sin FKs cruzadas).
9. Alta de planes de mejora desde la interfaz (hoy se listan los existentes).
