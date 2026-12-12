# Entorno de Gestión de Horarios

Instale las dependencias PHP y JavaScript del portal y Python con `Engine/python/requirements.txt`. El intérprete se configura mediante `HORARIOS_PYTHON`. PDF y Excel reutilizan Dompdf y PhpSpreadsheet, ya presentes. ReportLab y PyMuPDF son opcionales para generar y revisar el informe de pruebas.

Los comandos completos de instalación, migración y arranque están en [planificación por sedes](DISTRIBUCION_DOCENTE_POR_SEDES.md). No copiar rutas personales ni credenciales de las pruebas al despliegue.

Las pruebas de integración usan una base PostgreSQL nueva, migrada, con prefijo `horarios_sedes_test_`. Las clases históricas que recrean esquemas requieren sus propias bases aisladas y las variables de habilitación indicadas en cada clase. No compartir esas bases con la prueba del navegador ni con datos de trabajo.

El navegador utiliza el mismo código y núcleo HTTP del portal. `preparar_sedes_navegador.php --flujo` crea datos controlados solo en la base permitida, y `router_sedes_navegador.php` sirve el portal con esa conexión. No sustituye la autenticación ni las acciones por respuestas simuladas.

Los archivos de ejecución quedan en `output/cierre`; el informe final está en `output/pdf`. Los archivos de prueba deben ser reproducibles y los datos controlados no forman parte del catálogo productivo. No incorporar automáticamente archivos sin seguimiento previos del usuario.
