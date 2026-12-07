<?php

/*
 * Ayuda de cada módulo (botón «Ayuda» de la barra lateral).
 * `seccion` = etiqueta del menú: la guía solo aparece si el usuario ve esa sección.
 * `permiso` (opcional): además exige ese permiso.
 */
return [
    'CAL' => [
        'resumen' => 'Calidad reúne los procesos, indicadores, evidencias y planes de mejora que sustentan la acreditación de la escuela.',
        'guias' => [
            ['seccion' => 'Mapa de procesos', 'titulo' => 'Cómo consultar un proceso', 'pasos' => ['Abre «Mapa de procesos» y busca el proceso.', 'Entra en él para ver sus indicadores, documentos, responsables y requisitos relacionados.']],
            ['seccion' => 'Indicadores', 'permiso' => 'calidad.registrar-mediciones', 'titulo' => 'Cómo registrar una medición', 'pasos' => ['Abre «Indicadores» y elige el indicador.', 'En «Registrar medición» completa las variables del periodo.', 'Pulsa «Guardar medición». El sistema calcula el resultado; luego puede validarse u observarse.']],
            ['seccion' => 'Requisitos', 'permiso' => 'calidad.evaluar-requisitos', 'titulo' => 'Cómo evaluar un requisito', 'pasos' => ['Abre «Requisitos» y entra al requisito.', 'Vincula las evidencias que lo sustentan con «Vincular evidencia».', 'Pulsa «Registrar evaluación».']],
            ['seccion' => 'Evidencias', 'permiso' => 'calidad.cargar-evidencias', 'titulo' => 'Cómo cargar una evidencia', 'pasos' => ['Abre «Evidencias» y pulsa «Cargar evidencia».', 'Escribe el título, adjunta el archivo o un enlace externo e indica origen, periodo y requisito.', 'Quien revisa puede validarla, observarla o rechazarla.']],
            ['seccion' => 'Brechas', 'titulo' => 'Cómo saber qué falta', 'pasos' => ['Abre «Brechas».', 'Revisa documentos por cargar, requisitos con brecha e indicadores sin resultado.']],
            ['seccion' => 'Mejora continua', 'titulo' => 'Cómo seguir los planes de mejora', 'pasos' => ['Abre «Mejora continua» y revisa el avance de cada plan.']],
            ['seccion' => 'Documentos', 'titulo' => 'Cómo encontrar un documento', 'pasos' => ['Abre «Documentos» para consultar sílabos y documentos institucionales y de calidad.']],
        ],
    ],
    'PMA' => [
        'resumen' => 'Pre Matrícula permite registrar los cursos que se piensan llevar y planificar la demanda de la escuela.',
        'guias' => [
            ['seccion' => 'Registro', 'titulo' => 'Cómo crear tu cuenta de estudiante', 'pasos' => ['Abre «Registro», completa tus datos y pulsa «Registrarme».']],
            ['seccion' => 'Mi prematrícula', 'titulo' => 'Cómo registrar tu prematrícula', 'pasos' => ['Abre «Mi prematrícula» dentro de una ventana abierta.', 'Selecciona tus cursos; puedes quitar los que no quieras.', 'Pulsa «Registrar prematrícula» y confirma.', 'Si necesitas cambiarla, usa «Corregir prematrícula».']],
            ['seccion' => 'Mis constancias', 'titulo' => 'Cómo obtener tu constancia', 'pasos' => ['Abre «Mis constancias» y descarga la del período que necesites.']],
            ['seccion' => 'Historial académico', 'titulo' => 'Cómo revisar el historial académico', 'pasos' => ['Abre «Historial académico» para ver los cursos registrados.']],
            ['seccion' => 'Períodos', 'titulo' => 'Cómo crear un período', 'pasos' => ['Abre «Períodos», completa los datos y pulsa «Crear período».', 'Entra a un período para editarlo.']],
            ['seccion' => 'Cursos y malla curricular', 'titulo' => 'Cómo importar la malla', 'pasos' => ['Abre «Cursos y malla curricular», carga el archivo y pulsa «Validar».', 'Revisa el resultado y pulsa «Confirmar importación».']],
            ['seccion' => 'Ventanas', 'titulo' => 'Cómo abrir una ventana de prematrícula', 'pasos' => ['Abre «Ventanas», indica las fechas y pulsa «Crear ventana».']],
            ['seccion' => 'Registros', 'titulo' => 'Cómo buscar una prematrícula', 'pasos' => ['Abre «Registros», filtra y pulsa «Buscar».']],
            ['seccion' => 'Demanda', 'titulo' => 'Cómo ver la demanda por curso', 'pasos' => ['Abre «Demanda» y elige un curso para ver las personas interesadas.']],
            ['seccion' => 'Cuentas', 'titulo' => 'Cómo administrar cuentas', 'pasos' => ['Abre «Cuentas», busca la cuenta o pulsa «Crear cuenta».']],
        ],
    ],
    'BIE' => [
        'resumen' => 'Bienestar atiende alertas de riesgo, solicitudes de apoyo, citas y normativa para acompañar al estudiante.',
        'guias' => [
            ['seccion' => 'Mis Solicitudes', 'titulo' => 'Cómo presentar una solicitud', 'pasos' => ['Abre «Mis Solicitudes» y pulsa «Nueva solicitud».', 'Elige el trámite, completa los datos y adjunta los requisitos.', 'Pulsa «Enviar solicitud».', 'Si queda observada, ábrela y usa «Corregir lo observado».']],
            ['seccion' => 'Mis Citas', 'titulo' => 'Cómo consultar tus citas', 'pasos' => ['Abre «Mis Citas» para ver fecha, hora y modalidad.']],
            ['seccion' => 'Reportar Riesgo', 'titulo' => 'Cómo reportar a un estudiante', 'pasos' => ['Abre «Reportar Riesgo», identifica al estudiante y describe el motivo.', 'Envía el reporte y sigue su etapa en «Mis Reportes».']],
            ['seccion' => 'Alertas en Revisión', 'titulo' => 'Cómo derivar una alerta a Bienestar', 'pasos' => ['Abre «Alertas en Revisión».', 'Revisa cada alerta y pulsa «Pasar a Bienestar» o «Descartar».']],
            ['seccion' => 'Recepción Solicitudes', 'titulo' => 'Cómo recibir una solicitud', 'pasos' => ['Abre «Recepción Solicitudes» y entra a la solicitud.', 'Pásala a revisión, obsérvala o remítela a Bienestar.']],
            ['seccion' => 'Panel de Alertas', 'titulo' => 'Cómo atender una alerta', 'pasos' => ['Abre «Panel de Alertas» y elige la alerta.', 'Agenda una cita, abre un caso o descártala.']],
            ['seccion' => 'Casos y Citas', 'titulo' => 'Cómo dar seguimiento a un caso', 'pasos' => ['Abre «Casos y Citas» y entra al caso.', 'Programa citas, registra resultados e informes, deriva o cierra el caso.']],
            ['seccion' => 'Catálogo Trámites UNT', 'titulo' => 'Cómo publicar un trámite', 'pasos' => ['Abre «Catálogo Trámites UNT» y pulsa «Nuevo trámite».', 'Define sus requisitos y guarda.']],
            ['seccion' => 'Dictaminar Solicitudes', 'titulo' => 'Cómo dictaminar una solicitud', 'pasos' => ['Abre «Dictaminar Solicitudes», revisa documentos e historial.', 'Pulsa «Aprobar» o «Rechazar».']],
            ['seccion' => 'Estadísticas y Reportes', 'titulo' => 'Cómo sacar reportes', 'pasos' => ['Abre «Estadísticas y Reportes» y filtra por periodo o fechas.', 'Usa «Descargar CSV» o «Vista Imprimible / PDF».']],
            ['seccion' => 'Normativa Académica', 'titulo' => 'Cómo consultar la normativa', 'pasos' => ['Abre «Normativa Académica» y elige el artículo.']],
        ],
    ],
    'INV' => [
        'resumen' => 'Investigación Formativa gestiona cursos, grupos, títulos, avances, rúbricas y encuestas de investigación.',
        'guias' => [
            ['seccion' => 'Dirección', 'titulo' => 'Cómo revisar los indicadores', 'pasos' => ['Abre «Dirección» y filtra por escuela, periodo, curso o línea.', 'Entra a los resultados para ver el detalle.']],
            ['seccion' => 'Cursos y habilitación', 'titulo' => 'Cómo habilitar secciones y encuestas', 'pasos' => ['Abre «Cursos y habilitación» y elige la sección.', 'Habilítala. En la encuesta, agrega preguntas, guarda el borrador y publícala.']],
            ['seccion' => 'Secretaría', 'titulo' => 'Cómo trabajar desde Secretaría', 'pasos' => ['Abre «Secretaría» y gestiona las encuestas de las secciones.']],
            ['seccion' => 'Docencia', 'titulo' => 'Cómo preparar un curso', 'pasos' => ['Abre «Docencia» y elige el curso.', 'Guarda las competencias, el cronograma y la rúbrica.']],
            ['seccion' => 'Grupos y avances', 'titulo' => 'Cómo revisar un grupo', 'pasos' => ['Abre «Grupos y avances» y busca el grupo.', 'Revisa su título y avances y pulsa «Registrar revisión».']],
            ['seccion' => 'Estudiante', 'titulo' => 'Cómo crear tu grupo y registrar el título', 'pasos' => ['Abre «Estudiante» y elige tu curso.', 'Crea el grupo con «Crear grupo» y guarda el título del proyecto.', 'Si hay encuesta publicada, respóndela con «Enviar respuesta».']],
        ],
    ],
    'SES' => [
        'resumen' => 'Seguimiento al Estudiante organiza expedientes, tutorías, planes de tutoría y nivelación.',
        'guias' => [
            ['seccion' => 'Inicio y expedientes', 'titulo' => 'Cómo abrir un expediente y pedir tutoría', 'pasos' => ['En «Inicio y expedientes» busca por nombre o código universitario.', 'Abre el expediente; desde ahí se ven las solicitudes y se usa «Solicitar tutoría».']],
            ['seccion' => 'Avisos de tutoría', 'titulo' => 'Cómo atender avisos', 'pasos' => ['Abre «Avisos de tutoría», revisa cada aviso y márcalo como leído.']],
            ['seccion' => 'Ingreso y nivelación', 'titulo' => 'Cómo ver tu nivelación', 'pasos' => ['Abre «Ingreso y nivelación» para ver el perfil de ingreso y las inscripciones.']],
            ['seccion' => 'Sesiones de nivelación', 'titulo' => 'Cómo ver tus sesiones', 'pasos' => ['Abre «Sesiones de nivelación» para consultar tu agenda.']],
            ['seccion' => 'Asignaciones', 'titulo' => 'Cómo asignar o cerrar una tutoría', 'pasos' => ['Abre «Asignaciones» y elige el ámbito.', 'Asigna docente al estudiante, o cierra la asignación indicando causa y motivo.']],
            ['seccion' => 'Planes de tutoría', 'titulo' => 'Cómo enviar tu aporte al plan', 'pasos' => ['Abre «Planes de tutoría».', 'Completa el cronograma, añade actividades, guarda y presenta tu aporte.']],
            ['seccion' => 'Revisar aportes', 'titulo' => 'Cómo revisar aportes', 'pasos' => ['Abre «Revisar aportes» y entra a «Ver aporte presentado» para aprobarlo u observarlo.']],
            ['seccion' => 'Plan general', 'titulo' => 'Cómo publicar o consultar el plan general', 'pasos' => ['Abre «Plan general».', 'Para publicar, adjunta el PDF aprobado (máximo 5 MB) y confirma.']],
            ['seccion' => 'Lotes de Secretaría', 'titulo' => 'Cómo revisar lotes', 'pasos' => ['Abre «Lotes de Secretaría», valida y guarda una revisión.']],
            ['seccion' => 'Recepción CSV', 'titulo' => 'Cómo prevalidar un CSV', 'pasos' => ['Abre «Recepción CSV» y descarga la plantilla.', 'Llénala, súbela y revisa el resultado de la prevalidación.']],
            ['seccion' => 'Documentos', 'titulo' => 'Cómo publicar materiales', 'pasos' => ['Abre «Documentos», adjunta el PDF y publícalo para los estudiantes inscritos.']],
        ],
    ],
    'HOR' => [
        'resumen' => 'Gestión de Horarios prepara la oferta, la disponibilidad docente y la programación académica publicada.',
        'guias' => [
            ['seccion' => 'Horarios publicados', 'titulo' => 'Cómo consultar un horario', 'pasos' => ['Abre «Horarios publicados», selecciona el periodo y pulsa «Consultar horario».', 'Descárgalo en PDF o Excel cuando la opción esté disponible.']],
            ['seccion' => 'Panel de ambientes', 'titulo' => 'Cómo ver la ocupación de aulas', 'pasos' => ['Abre «Panel de ambientes», filtra y pulsa «Consultar».']],
            ['seccion' => 'Mi horario', 'titulo' => 'Cómo ver tu horario docente', 'pasos' => ['Abre «Mi horario» y pulsa «Consultar horario».']],
            ['seccion' => 'Mi disponibilidad', 'titulo' => 'Cómo registrar tu disponibilidad', 'pasos' => ['Abre «Mi disponibilidad» y pulsa «Editar disponibilidad».', 'Marca tus horas y pulsa «Guardar disponibilidad».']],
            ['seccion' => 'Espacio de trabajo', 'titulo' => 'Cómo crear un periodo', 'pasos' => ['Abre «Espacio de trabajo» y pulsa «Nuevo periodo» o «Editar periodo».']],
            ['seccion' => 'Oferta académica', 'titulo' => 'Cómo preparar la oferta', 'pasos' => ['Abre «Oferta académica», pulsa «Crear oferta» y ajusta la demanda.']],
            ['seccion' => 'Secciones', 'titulo' => 'Cómo crear secciones', 'pasos' => ['Abre «Secciones» y pulsa «Crear sección», o revisa la propuesta de creación y confírmala.']],
            ['seccion' => 'Asignación docente', 'titulo' => 'Cómo asignar un docente', 'pasos' => ['Abre «Asignación docente», elige la actividad y guarda la propuesta.']],
            ['seccion' => 'Ambientes', 'titulo' => 'Cómo revisar ambientes', 'pasos' => ['Abre «Ambientes» para consultar y actualizar aulas y laboratorios.']],
            ['seccion' => 'Restricciones', 'titulo' => 'Cómo agregar una restricción', 'pasos' => ['Abre «Restricciones», pulsa «+ Nueva restricción» y guarda.']],
            ['seccion' => 'Generación', 'titulo' => 'Cómo generar el horario', 'pasos' => ['Abre «Generación» y comprueba los datos del periodo.', 'Corrige los errores y pulsa «Generar horario».']],
            ['seccion' => 'Revisión', 'titulo' => 'Cómo revisar y publicar', 'pasos' => ['Abre «Revisión», revisa la versión generada y publícala o retírala.']],
        ],
    ],
    'COT' => [
        'resumen' => 'COTECU gestiona sílabos y planes curriculares: carga, revisión con lista de cotejo y documentos oficiales.',
        'guias' => [
            ['seccion' => 'Mis sílabos', 'titulo' => 'Cómo subir un sílabo', 'pasos' => ['Abre «Mis sílabos» y elige el semestre.', 'Pulsa «Subir sílabo», adjunta el archivo y «Guardar sílabo». Solo se puede en el semestre activo.']],
            ['seccion' => 'Sílabos', 'titulo' => 'Cómo consultar sílabos', 'pasos' => ['Abre «Sílabos», filtra y descarga el que necesites.']],
            ['seccion' => 'Revisar sílabos', 'titulo' => 'Cómo revisar un sílabo', 'pasos' => ['Abre «Revisar sílabos» y elige uno.', 'Marca la lista de cotejo y pulsa «Guardar y cerrar revisión».']],
            ['seccion' => 'Mis planes', 'titulo' => 'Cómo subir un plan curricular', 'pasos' => ['Abre «Mis planes», pulsa «Subir plan curricular» y guárdalo.']],
            ['seccion' => 'Planes curriculares', 'titulo' => 'Cómo consultar planes', 'pasos' => ['Abre «Planes curriculares» y descarga el plan.']],
            ['seccion' => 'Revisar planes', 'titulo' => 'Cómo revisar un plan', 'pasos' => ['Abre «Revisar planes», completa la lista de cotejo y cierra la revisión.']],
            ['seccion' => 'Documentos oficiales', 'titulo' => 'Cómo leer documentos oficiales', 'pasos' => ['Abre «Documentos oficiales» y elige un documento; se muestra en modo de solo lectura.']],
        ],
    ],
    'PRA' => [
        'resumen' => 'Gestión de Prácticas cubre empresas, convocatorias, postulaciones, validación, supervisión y cierre de prácticas.',
        'guias' => [
            ['seccion' => 'Empresas', 'titulo' => 'Cómo registrar una empresa', 'pasos' => ['Abre «Empresas», completa los datos (RUC de 11 dígitos) y pulsa «Registrar empresa».']],
            ['seccion' => 'Revisar convocatorias', 'titulo' => 'Cómo aprobar una convocatoria', 'pasos' => ['Abre «Revisar convocatorias» y entra a la convocatoria.', 'Pulsa «Aprobar y publicar» o «Devolver con observaciones».']],
            ['seccion' => 'Validar prácticas', 'titulo' => 'Cómo validar una práctica', 'pasos' => ['Abre «Validar prácticas», revisa datos y documentos y asigna supervisor.', 'Pulsa «Validar y poner en curso» o devuélvela con observaciones.']],
            ['seccion' => 'Perfil de la empresa', 'titulo' => 'Cómo actualizar tu empresa', 'pasos' => ['Abre «Perfil de la empresa», edita y pulsa «Guardar perfil». Ahí mismo cambias la contraseña.']],
            ['seccion' => 'Mis convocatorias', 'titulo' => 'Cómo publicar una convocatoria', 'pasos' => ['Abre «Mis convocatorias» y crea una.', 'Pulsa «Enviar a revisión» y corrige lo observado.', 'Ciérrala cuando termine.']],
            ['seccion' => 'Convocatorias', 'titulo' => 'Cómo enviar tu postulación', 'pasos' => ['Abre «Convocatorias», entra a una vigente y pulsa «Registrar mi postulación».']],
            ['seccion' => 'Mis postulaciones', 'titulo' => 'Cómo informar el resultado', 'pasos' => ['Abre «Mis postulaciones» y marca si fuiste seleccionado.', 'Si lo fuiste, pulsa «Registrar mi práctica».']],
            ['seccion' => 'Mis prácticas', 'titulo' => 'Cómo completar tu práctica', 'pasos' => ['Abre «Mis prácticas», sube los documentos y envía la información para revisión.']],
            ['seccion' => 'Prácticas asignadas', 'titulo' => 'Cómo supervisar y cerrar', 'pasos' => ['Abre «Prácticas asignadas» y entra a la práctica.', 'Registra seguimientos y la nota, y cierra la práctica.']],
        ],
    ],
    'TES' => [
        'resumen' => 'Tesis y Proyecto de Tesis acompaña el proyecto desde su registro hasta la sustentación.',
        'guias' => [
            ['seccion' => 'Mi proyecto', 'titulo' => 'Cómo registrar tu proyecto', 'pasos' => ['Abre «Mi proyecto» y completa título, datos, cronograma y presupuesto.', 'Pulsa «Registrar proyecto».']],
            ['seccion' => 'Avances', 'titulo' => 'Cómo enviar un avance', 'pasos' => ['Abre «Avances», adjunta el PDF y pulsa «Enviar entrega».']],
            ['seccion' => 'Observaciones', 'titulo' => 'Cómo levantar observaciones', 'pasos' => ['Abre «Observaciones», responde cada una y adjunta o elige la entrega corregida.']],
            ['seccion' => 'Mis proyectos', 'titulo' => 'Cómo revisar como asesor', 'pasos' => ['Abre «Mis proyectos» y elige el proyecto.', 'Completa la rúbrica, agrega observaciones y envía la revisión.', 'Cuando estén corregidas, dalas por levantadas y da conformidad.']],
            ['seccion' => 'Proyectos asignados', 'titulo' => 'Cómo evaluar como jurado', 'pasos' => ['Abre «Proyectos asignados», revisa con la rúbrica y verifica las correcciones.']],
            ['seccion' => 'Panel general', 'titulo' => 'Cómo dirigir los proyectos', 'pasos' => ['Abre «Panel general» y revisa lo que requiere acción.', 'Desde cada proyecto solicita asesor, genera el oficio o asigna jurado.']],
            ['seccion' => 'Resoluciones', 'titulo' => 'Cómo registrar una resolución', 'pasos' => ['Abre «Resoluciones», completa los datos y pulsa «Registrar resolución».']],
            ['seccion' => 'Sustentaciones', 'titulo' => 'Cómo gestionar sustentaciones', 'pasos' => ['Abre «Sustentaciones».', 'Secretaría programa y notifica; el jurado registra su resultado.']],
            ['seccion' => 'Actas y dictámenes', 'titulo' => 'Cómo cerrar un acta', 'pasos' => ['Abre «Actas y dictámenes», imprime el acta, sube el documento firmado e informa al Director.']],
        ],
    ],
    'MAT' => [
        'resumen' => 'Matrícula no Regular controla casos de alumnos no regulares, notas, actas y reportes.',
        'guias' => [
            ['seccion' => 'Alumnos no regulares', 'titulo' => 'Cómo registrar un caso', 'pasos' => ['Abre «Alumnos no regulares» y pulsa «Registrar».', 'En «Inicio» puedes usar «Detectar casos en la matrícula».']],
            ['seccion' => 'Bitácora', 'titulo' => 'Cómo anotar en la bitácora', 'pasos' => ['Abre «Bitácora» y pulsa «Añadir a la bitácora».']],
            ['seccion' => 'Reportes', 'titulo' => 'Cómo generar un reporte', 'pasos' => ['Abre «Reportes», elige los filtros y pulsa «Aplicar».']],
            ['seccion' => 'Notas de estudiantes', 'titulo' => 'Cómo revisar notas', 'pasos' => ['Abre «Notas de estudiantes». Si un acta cerrada debe corregirse, usa «Reabrir».']],
            ['seccion' => 'Mis secciones', 'titulo' => 'Cómo registrar notas', 'pasos' => ['Abre «Mis secciones», crea los componentes y guarda las notas.', 'Al terminar pulsa «Cerrar acta».']],
            ['seccion' => 'Mis notas', 'titulo' => 'Cómo ver tus notas', 'pasos' => ['Abre «Mis notas» para consultar tus calificaciones.']],
        ],
    ],
    'EGR' => [
        'resumen' => 'Seguimiento al Egresado reúne padrón, encuestas, empleadores e indicadores de trayectoria profesional.',
        'guias' => [
            ['seccion' => 'Mi contacto', 'titulo' => 'Cómo actualizar tu contacto', 'pasos' => ['Abre «Mi contacto», edita y pulsa «Guardar mis datos».']],
            ['seccion' => 'Mi historial', 'titulo' => 'Cómo ver tu historial', 'pasos' => ['Abre «Mi historial» para revisar tus respuestas.']],
            ['seccion' => 'Padrón y promociones', 'titulo' => 'Cómo registrar egresados', 'pasos' => ['Abre «Padrón y promociones».', 'Registra un alumno o una promoción y confirma el egreso.']],
            ['seccion' => 'Campañas e invitaciones', 'titulo' => 'Cómo encuestar egresados', 'pasos' => ['Abre «Campañas e invitaciones» y pulsa «+ Nueva campaña».', 'Entra al detalle para enviar invitaciones y recordatorios.']],
            ['seccion' => 'Encuesta empresarial', 'titulo' => 'Cómo encuestar empleadores', 'pasos' => ['Abre «Encuesta empresarial», crea la campaña y genera los enlaces.', 'Cópialos o descarga la lista y revisa las respuestas.']],
            ['seccion' => 'Indicadores I1 a I6', 'titulo' => 'Cómo consultar indicadores', 'pasos' => ['Abre «Indicadores I1 a I6» y aplica filtros.', 'Usa «Cómo se calcula» y «Ver evidencias» para el sustento.']],
            ['seccion' => 'Evaluación institucional', 'titulo' => 'Cómo registrar informes', 'pasos' => ['Abre «Evaluación institucional», pulsa «+ Nuevo informe» y guarda o valida.']],
        ],
    ],
];
