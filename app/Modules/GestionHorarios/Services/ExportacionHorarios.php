<?php

namespace App\Modules\GestionHorarios\Services;

use App\Modules\GestionHorarios\Repositories\ConsultaPeriodosRepository;
use Dompdf\Dompdf;
use Illuminate\Database\ConnectionInterface;
use RuntimeException;

/**
 * Exportación de horarios persistidos. No modifica sesiones ni permisos.
 * La autorización corresponde al componente Livewire que invoca el servicio.
 */
final class ExportacionHorarios
{
    public function __construct(private readonly ConnectionInterface $db) {}

    public function consultar(int $periodo, int $horario, string $ciclo = '', string $seccion = ''): array
    {
        $datos = (new ConsultaHorarios($this->db))->consultar($periodo, $horario, $ciclo, $seccion);
        if (! $datos['seleccion']) {
            throw new RuntimeException('El horario no pertenece al periodo seleccionado.');
        }
        $datos['periodoSeleccionado'] = $datos['periodos']->firstWhere('id_periodo', $periodo);
        $datos['bloquesPeriodo'] = (new ConsultaPeriodosRepository($this->db))->bloques($periodo);

        return $datos;
    }

    private function preparar(array $datos): array
    {
        if ($datos['sesiones']->isEmpty()) {
            throw new RuntimeException('No hay actividades para exportar.');
        }
        $docentes = [];
        foreach ($datos['docentes'] as $actividad => $asignaciones) {
            $docentes[(string) $actividad] = $asignaciones->map(
                fn ($d) => trim(implode(' ', array_filter([
                    $d->nombres, $d->apellido_paterno, $d->apellido_materno,
                ], fn ($v) => $v !== null && $v !== '')))
            )->unique()->values()->all();
        }

        return (new DistribucionHoraria)->preparar(
            $datos['sesiones']->all(),
            $docentes,
            ($datos['bloquesPeriodo'] ?? collect())->all(),
            $datos['alcanceExportacion'] ?? '', (bool) ($datos['formatoAcademico'] ?? $datos['exportacionAcademicaQa'] ?? false)
        );
    }

    public function pdf(array $datos): string
    {
        $datos['gruposExportacion'] = $this->preparar($datos);
        $logo = public_path('images/logoInfo.png');
        if (! is_file($logo)) {
            $logo = public_path('img/logo-informatica.png');
        }
        if ($datos['formatoAcademico'] ?? $datos['exportacionAcademicaQa'] ?? false) {
            return (new PdfAcademicoA4)->generar($datos['gruposExportacion'], $datos, is_file($logo) ? $logo : null);
        }
        $datos['logoInstitucional'] = is_file($logo)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logo))
            : null;
        $dompdf = new Dompdf;
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->loadHtml(view(($datos['formatoAcademico'] ?? $datos['exportacionAcademicaQa'] ?? false) ? 'modules.gestion-horarios.exportacion-academica-qa-pdf' : 'modules.gestion-horarios.exportacion-pdf', $datos)->render(), 'UTF-8');
        $dompdf->render();

        return $dompdf->output();
    }

    public function xlsx(array $datos): string
    {
        return (new XlsxAcademicoA4)->generar($this->preparar($datos), $datos);
    }
}
