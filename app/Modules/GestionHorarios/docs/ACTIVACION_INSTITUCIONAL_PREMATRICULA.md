# Integración de demanda con Prematrícula

Gestión de Horarios consume `ProveedorDemandaAcademica` mediante el adaptador compartido existente. La importación guarda la captura, procedencia, completitud y versión disponibles. No identifica la demanda estimada con vacantes ofertadas ni matrícula efectiva.

El contrato disponible agrega demanda por curso y no entrega desglose por sede. La interfaz exige confirmar la aplicación a la sede seleccionada. El usuario puede modificar las vacantes importadas, guardar y recalcular secciones. Una actualización exige revalidar las propuestas anteriores.

La preparación puede comenzar íntegramente de forma manual sin disponibilidad de Prematrícula. Un fallo de la fuente muestra un mensaje concreto y conserva esa alternativa.

La prueba de navegador utiliza el contrato real con registros controlados y comprueba importación, edición y persistencia. Los contratos históricos de cierre y consolidación se conservan para sus consumidores; no bloquean el registro manual de la oferta por sedes.
