# Acceso por rol del portal

Gestión de Horarios utiliza la sesión web y los roles del portal. Dirección y secretaría acceden al flujo administrativo completo. Dirección aprueba, publica y archiva; secretaría prepara, edita y valida. El profesor administra únicamente su propia disponibilidad y consulta su horario. El alumno consulta horarios publicados de su sede y plan.

El contexto académico es la Escuela de Ingeniería Informática registrada en Core y sus dos sedes. `ContextoAcademicoHorarios` identifica esa escuela por su denominación institucional y obtiene sus planes; no inventa un ID ni amplía el alcance a todas las escuelas cuando falta o resulta ambiguo el catálogo. Esto es una delimitación académica de datos, no una segunda comprobación de la cuenta.

La identidad docente se resuelve mediante la relación existente entre el correo guardado de la cuenta, `seguridad.usuario`, `core.persona` y `core.docente`. La sede del alumno se obtiene de su contexto persistido. Una coincidencia entre códigos de sección nunca sustituye esa relación.

Las pruebas `InicioModuloTest`, `AmbitoConsultaAdministrativaTest`, `AmbitoEscuelaTest` y `FlujoAcademicoSedesTest` comprueban navegación, roles y contexto. La prueba de navegador recorre los cuatro perfiles mediante el inicio de sesión habitual del portal.
