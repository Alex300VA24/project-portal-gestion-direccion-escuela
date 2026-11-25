# Base de datos general

PostgreSQL 17 con un único catálogo (`portal_gestion_direccion`) dividido en esquemas. Cada módulo es dueño de su esquema; los datos que comparten varios módulos viven en esquemas generales.

## 1. Esquemas

| Tipo | Esquema | Tablas | Contenido |
| --- | --- | ---: | --- |
| General | `public` | 14 | Infraestructura Laravel: `users`, `sessions`, `cache`, `jobs`, `migrations`, roles y permisos de Spatie |
| General | `core` | 22 | Datos académicos compartidos: persona, estudiante, docente, facultad, escuela, plan de estudios, curso, período, sección, ubigeo |
| General | `seguridad` | 10 | Identidad y acceso: usuario, rol, permiso, tokens, registro de acceso, auditoría inalterable, `modulo_sistema` |
| General | `comun` | 7 | Utilidades: archivo, empresa, contacto de empresa, notificación, parámetro del sistema, día no laborable, sector económico |
| Módulo | `prematricula` | 10 | Pre Matrícula |
| Módulo | `bienestar` | 25 | Bienestar |
| Módulo | `investigacion_formativa` | 11 | Investigación Formativa |
| Módulo | `seguimiento_estudiante` | 39 | Seguimiento al Estudiante |
| Módulo | `calidad` | 12 | Calidad |
| Módulo | `gestion_horarios` | 21 | Gestión de Horarios |
| Módulo | `cotecu` | 11 | COTECU |
| Módulo | `gestion_practicas` | 11 | Gestión de Prácticas |
| Módulo | `tesis` | 22 | Tesis y Proyecto de Tesis |
| Módulo | `gestion_matriculas` | 12 | Matricular no Regular (más la vista `v_historial_academico`) |
| Módulo | `seguimiento_egresado` | 45 | Seguimiento al Egresado (más 10 vistas de indicadores) |

`config/modules.php` es el inventario oficial de módulos y esquemas. La tabla `seguridad.modulo_sistema` se siembra con los 11 módulos.

## 2. Reglas de dependencia

1. Las claves foráneas de un módulo solo pueden apuntar a su propio esquema, a `core`, `seguridad`, `comun` o `public`.
2. Nunca hay FK entre esquemas de módulos distintos. Si un módulo necesita identificar un registro de otro, guarda el id como referencia lógica (sin FK) y lo resuelve en la capa de servicio. Ejemplo: `gestion_matriculas.id_solicitud_prematricula`.
3. Todas las tablas se escriben calificadas: `esquema.tabla`.
4. `seguridad.auditoria` es inalterable: un trigger (`seguridad.auditoria_inalterable`) bloquea `UPDATE` y `DELETE`.
5. La autenticación de Laravel y los roles de Spatie siguen en `public`. La identidad académica (`seguridad.usuario`) convive con `public.users`; aún no se reemplazó una por otra.

```text
        módulo A          módulo B
           │                 │
           └───────┬─────────┘
                   ▼
      core · seguridad · comun · public
```

## 3. Tablas por esquema

| Esquema | Tablas |
| --- | --- |
| `core` | ambiente, area_formacion, curso, curso_plan, curso_prerequisito, departamento_academico, docente, docente_linea, equivalencia_curso, escuela_profesional, estudiante, facultad, linea_investigacion, modalidad_ingreso, pais, periodo_academico, persona, plan_estudios, seccion, ubigeo_departamento, ubigeo_distrito, ubigeo_provincia |
| `seguridad` | auditoria, modulo_sistema, permiso, registro_acceso, rol, rol_permiso, solicitud_acceso, token_usuario, usuario, usuario_rol |
| `comun` | archivo, contacto_empresa, dia_no_laborable, empresa, notificacion, parametro_sistema, sector_economico |
| `prematricula` | cambio_historial, cronograma_prematricula, detalle_solicitud, historial_academico, importacion_historial, limite_creditos_estudiante, revision_curso, revision_solicitud, solicitud_prematricula, validacion_solicitud |
| `bienestar` | alerta_bitacora, alerta_riesgo, beneficio, caso_bienestar, cita, deporte, derivacion, especialidad, especialista, estudiante_condicion, estudiante_deporte, historial_estado_caso, horario_disponible, perfil_socioeconomico, reporte, seguimiento_derivacion, solicitud_apoyo, solicitud_documento, solicitud_historial, solicitud_requisito_documento, tipo_caso, tipo_condicion, tipo_solicitud, tipo_solicitud_requisito |
| `investigacion_formativa` | criterio, entrega, entregable, evaluacion, evaluacion_criterio, grupo, grupo_estudiante, observacion, proyecto, rubrica, tipo_producto |
| `seguimiento_estudiante` | alerta_sat, atencion, atencion_compromiso, atencion_derivacion, atencion_evento, atencion_evidencia, atencion_motivo, atencion_participante, atencion_sesion_revision, brecha_ingreso, consejeria_ambito, consejeria_registro, coordinacion_ambito, dimension_brecha, expediente, identidad_cuenta, motivo_atencion, nivelacion_asistencia, nivelacion_calificacion, nivelacion_criterio_evaluacion, nivelacion_grupo, nivelacion_material, nivelacion_participante, nivelacion_sesion, operacion, parametro_sat, perfil_ingreso, programa_nivelacion, recepcion_lote, recepcion_revision, secretaria_ambito, situacion_academica, solicitud_cambio_cita, solicitud_estudiante, tipo_atencion, tutor_asignacion, tutor_habilitado, tutoria_aviso, tutoria_revision_pendiente |
| `calidad` | accion_mejora, comite_calidad_miembro, dimension_acreditacion, estandar, evidencia, indicador, indicador_estandar, medicion_indicador, meta_indicador, modelo_acreditacion, plan_mejora, proceso |
| `gestion_horarios` | actividad_academica, ajuste_demanda, ambiente_bloqueo, apertura_repeticion, asignacion_docente, bloque_horario, conflicto_horario, consolidacion_vacantes, declaracion_disponibilidad, demanda_curso, demanda_instantanea, detalle_horario, detalle_restriccion, disponibilidad_docente, horario, horario_revision, oferta_curso, oferta_seccion, restriccion, revision_oferta_pendiente, validacion_horario |
| `cotecu` | documentos_oficiales, lista_cotejo_items, lista_cotejo_silabos_items, listas_cotejo, listas_cotejo_silabos, planes_curriculares, resultados_items, resultados_silabos_items, revisiones_plan_curricular, revisiones_silabo, silabos |
| `gestion_practicas` | convocatoria, criterio_evaluacion, documento_practica, empresa_usuario, evaluacion, evaluacion_criterio, observacion_convocatoria, observacion_practica, postulacion, practica, seguimiento |
| `tesis` | acta, actividad_cronograma, asesor_proyecto, colaborador, criterio_rubrica, detalle_evaluacion, entrega, historial_estado, jurado_proyecto, observacion, partida_presupuesto, proyecto_estudiante, proyecto_tesis, recurso, reporte_similitud, resolucion, resultado_jurado, revision, rubrica, solicitud, sustentacion, tipo_solicitud |
| `gestion_matriculas` | acta_notas, alerta_descartada, asistencia, bitacora_caso, caso_no_regular, componente_evaluacion, cronograma_matricula, limite_creditos, matricula, matricula_detalle, nota, reserva_matricula |
| `seguimiento_egresado` | 45 tablas: catálogos `cat_*`, campañas, cohortes, egresado, contacto con historial, invitaciones, formación posterior, medición laboral, competencias, objetivos educacionales, satisfacción, importación de padrón, planes de acción, reportes e indicadores. Más 10 vistas `vw_*` (indicadores I1 a I6, cobertura e historial) |

## 4. Funciones, triggers y vistas

| Objeto | Descripción |
| --- | --- |
| `core.validar_curso_prerequisito_mismo_plan` | Un prerrequisito debe pertenecer al mismo plan de estudios |
| `seguridad.auditoria_inalterable` | Trigger que impide modificar o borrar la auditoría |
| `gestion_matriculas.calcular_creditos_matriculados` | Créditos matriculados de un estudiante |
| `gestion_matriculas.v_historial_academico` | Vista del historial académico |
| `gestion_practicas.calcular_nota_final` | Nota final de una práctica |
| `calidad.calcular_valor_indicador` | Valor calculado de un indicador |
| `tesis.calcular_nota_sustentacion` | Nota de sustentación |
| `gestion_horarios.fn_*` | Huella, validación, conflictos y transiciones de horarios |

### 4.1. Esquema `bienestar` (Actualización de Trámites UNT y Alertas)

- **`bienestar.tipo_solicitud`**: Catálogo administrable de procedimientos (TUPA/Convocatorias UNT).
  * Columnas: `id_tipo_solicitud` (PK), `nombre`, `descripcion`, `unidad_responsable`, `plazo_dias_habiles`, `base_normativa_fuente`, `estado_verificacion` (`pendiente_verificar`, `verificado`), `activo`, `created_at`, `updated_at`.
- **`bienestar.tipo_solicitud_requisito`**: Requisitos documentales específicos por tipo de trámite.
  * Columnas: `id_requisito` (PK), `id_tipo_solicitud` (FK), `nombre`, `descripcion`, `es_obligatorio`, `formatos_permitidos` (ej. `pdf,jpg,png`), `tamano_maximo_mb`, `id_archivo_plantilla` (FK nullable hacia `comun.archivo`), `orden`, `activo`, `created_at`, `updated_at`.
- **`bienestar.solicitud_requisito_documento`**: Documentos subidos por el estudiante para cada requisito individual.
  * Columnas: `id_solicitud_doc` (PK), `id_solicitud` (FK), `id_requisito` (FK), `id_archivo` (FK hacia `comun.archivo`), `estado_revision` (`pendiente`, `conforme`, `observado`), `comentario_revision`, `revisado_por` (FK nullable hacia `seguridad.usuario`), `revisado_en`, `subido_en`, `actualizado_en`.
- **`bienestar.alerta_bitacora`**: Auditoría inmutable de decisiones tomadas sobre alertas de riesgo.
  * Columnas: `id_bitacora` (PK), `id_alerta` (FK), `id_usuario` (FK hacia `seguridad.usuario`), `accion` (`pasado_a_bienestar`, `descartado`, `reabierto`), `motivo` (obligatorio al descartar o reabrir), `creado_en`.
- **`bienestar.alerta_riesgo.categoria_motivo`** (varchar 30): categoría que ve Secretaría en lugar del texto libre.
- **`bienestar.solicitud_apoyo.observacion_dictamen`** (text): dictamen visible para el estudiante; obligatorio al rechazar.
- **`bienestar.solicitud_historial`**: cada cambio de estado de una solicitud (anterior, nuevo, quién y cuándo).
- **`comun.notificacion`**: avisos sin datos sensibles para Secretaría, Bienestar, estudiantes y docentes.
- **`bienestar.solicitud_apoyo` (ampliada)**:
  * Estados del trámite: `enviada` (estudiante), `recibida` (secretaría), `observada` (vuelve a estudiante para subsanar), `remitida` (a Bienestar tras foliado externo verificado), `aprobada`, `rechazada` (dictamen Bienestar).
  * Nuevas columnas: `id_tipo_solicitud` (FK), `folio_externo_confirmado` (bool), `revisado_por_secretaria` (FK), `fecha_revision_secretaria`, `fecha_remision_bienestar`, `observacion_general_secretaria`.
- **`bienestar.alerta_riesgo` (ampliada)**:
  * Estados: `en_revision` (bandeja Secretaría), `remitida_bienestar` (derivada a Bienestar), `descartada` (con motivo auditado), `en_atencion`, `atendida`, `resuelta_automaticamente`.
  * Salvaguarda: Alertas automáticas de riesgo alto (ej. tercera matrícula o prioridad alta) tienen bloqueo institucional que impide su descarte.
  * Nuevas columnas: `fecha_filtro_secretaria`, `filtrado_por` (FK).

## 5. Migraciones

```text
database/migrations/                         # public: infraestructura Laravel
app/Shared/Database/Migrations/              # core, seguridad, comun
app/Modules/{Modulo}/Database/Migrations/    # esquema de cada módulo
```

Laravel mezcla y ordena todas las rutas de migración solo por nombre, y eso permitiría crear una tabla de módulo antes que `core`. Por eso el proyecto usa su propio comando, que ejecuta los grupos por separado y en orden: infraestructura, `app/Shared` y, por último, el módulo pedido.

```bash
php artisan module:migrate all               # todo, en orden
php artisan module:migrate gestion-practicas # un módulo (aplica antes lo compartido)
php artisan module:migrate:status all        # estado agrupado
```

- El historial es único: `public.migrations`.
- El contenedor `app` ejecuta `module:migrate all --force` al arrancar. Es idempotente.
- Una migración ya aplicada en un entorno compartido no se edita: se crea una nueva.
- Cada migración debe tener `down()` y usar nombres calificados (`esquema.tabla`).
- Una migración con FK hacia otro esquema debe tener un timestamp posterior a la que crea la tabla referenciada.
- Las migraciones de un módulo solo tocan su esquema. Las tablas de `core`, `seguridad` y `comun` se modifican únicamente desde `app/Shared/Database/Migrations`.

## 6. Operación

```bash
# conectar
docker compose exec postgresql sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"'

# dentro de psql
\dn                       -- esquemas
\dt bienestar.*           -- tablas de un esquema
\d  seguridad.usuario     -- estructura de una tabla
```

Datos en el volumen `app_postgresql_data`. `docker compose down` los conserva; `docker compose down -v` los borra.

Validación aislada (no toca el volumen real): `./scripts/validate-modular-database.ps1`. Levanta un entorno temporal en los puertos `18000` y `15433`, aplica dos pasadas de migraciones, comprueba conteos, FK y funciones, prueba todos los `down()` y limpia al terminar.
