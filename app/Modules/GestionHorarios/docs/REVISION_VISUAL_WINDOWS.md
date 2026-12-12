# Revisión en navegador en Windows

Use una base PostgreSQL aislada y el código del portal oficial. La prueba `flujo-completo.cjs` utiliza Chromium y registra capturas durante operaciones reales; no sustituye respuestas del servidor por imágenes o resultados simulados.

Compruebe etiquetas accesibles, foco, teclado, Shift, selección por arrastre, conservación al desplazarse, recuento seleccionado y confirmaciones de eliminación. En disponibilidad, el sentido de marcar o desmarcar se determina al iniciar el gesto y no cambia al volver sobre una celda.

Revise los mensajes de carga, estados vacíos, errores concretos y conservación de filtros. La cuadrícula manual, disponibilidad, consulta y exportaciones deben mostrar la misma información almacenada. Las restricciones se comprueban también en servidor.

No se modifican estilos generales. Las capturas de ejecución se guardan fuera del código productivo, en `output/cierre/navegador`. Consulte [la prueba funcional](MANUAL_FLUJOS_GESTION_HORARIOS.md) y el informe final para conocer el tamaño de navegador efectivamente comprobado; no asumir revisión de dispositivos que no se haya ejecutado.
