# Calendario de planificación CP-SAT (60 minutos)

La grilla original de planificación consta de lunes a sábado, 07:00–13:00 y 14:00–20:00 (12 bloques por día). El receso no es un bloque seleccionable. Esta configuración utiliza el contrato existente HORARIOS_MOTOR_V1, sin cambiar H24, pesos SOFT ni horas curriculares.

El seeder histórico utilizaba seis bloques de 100 minutos. La nueva grilla se crea para el periodo futuro de demostración cuando aún no tiene bloques; el escenario histórico 2026-II se conserva. El seeder no mezcla grillas si ya hay bloques. No volver a ejecutar el seeder para convertir una base existente: contiene también otros datos de demostración.

## Conversión de un periodo existente

Desde la raíz del portal, con dependencias instaladas, las tres migraciones de sedes aplicadas y la conexión PostgreSQL verificada. Detener el servidor y los trabajadores de cola antes de aplicar. Respaldar la base completa antes de cualquier modificación.

```powershell
$script = 'app/Modules/GestionHorarios/Engine/tools/normalizar_calendario.php'
php $script --self-test
php $script --listar
php $script 2027-I --preview
php $script 2027-I --apply C:/portalWeb/respaldo_calendario_2027-I.json
```

2027-I es un ejemplo; elegir el código real del periodo de planificación. La vista previa no modifica datos. El archivo JSON de respaldo contiene los bloques, disponibilidades, declaraciones y calendario previos; guardarlo fuera del repositorio y no compartirlo. Se exige una ruta nueva que no exista. El JSON no sustituye un respaldo PostgreSQL completo ni constituye un script de restauración.

La conversión solo opera sobre el periodo elegido. Se rechazan periodos con horarios o propuestas existentes y no se cambian sus publicaciones. Las franjas se trasladan únicamente si su unión cubre una hora completa: 08:00–09:40 permite marcar 08:00–09:00, pero no 09:00–10:00. Los intervalos parciales se conservan en el respaldo y requieren una nueva selección expresa. Los días de Valle y las habilitaciones se mantienen; no se amplía disponibilidad. No se modifica ninguna tabla de Core, ninguna regla del solver ni los horarios de otros periodos. Los docentes deben confirmar sus franjas nuevamente antes de generar.

La cuadrícula utiliza los bloques registrados en PostgreSQL y el calendario persistido coincide con ellos. La validación del motor seguirá rechazando actividades, bloqueos o sesiones externas incompatibles; no se transforman automáticamente.

## Verificación

`--self-test` ejecuta comprobaciones puras de los 12 bloques y de la conversión conservadora. La ejecución sobre PostgreSQL y el recorrido de navegador deben verificarse en una base aislada antes de usar datos de trabajo. No se incluye una nueva migración.
