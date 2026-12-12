<?php

namespace App\Modules\SeguimientoEstudiante\Services\Secretaria;

use App\Shared\Services\Integraciones\MatriculasParaRecepcion;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AplicarNotasRecibidas
{
    public function __construct(private readonly MatriculasParaRecepcion $matriculas) {}

    /** Se ejecuta en la transacción que revalida y confirma el lote. */
    public function aplicar(object $revision, array $filas, int $persona, int $cuenta, bool $autorizaReemplazo): void
    {
        $cambios = [];
        $porSeccion = [];
        foreach ($filas as $linea => $fila) {
            if ($fila['conciliacion'] === 'Coincide') {
                continue;
            }
            if ($fila['conciliacion'] === 'Diferencia' && ! $autorizaReemplazo) {
                throw ValidationException::withMessages(['revision' => 'Hay diferencias con Matrículas. Revisa las notas antes de autorizar el reemplazo.']);
            }
            if ((float) $fila['value'] !== round((float) $fila['value'], 2)) {
                throw ValidationException::withMessages(['archivo' => 'Revisa la precisión de las notas y vuelve a presentar el CSV.']);
            }
            $porSeccion[$fila['id_seccion']][$fila['id_detalle']][$fila['id_componente']] = $fila['value'];
            $cambios[] = ['fila' => $linea, 'estudiante' => $fila['id_estudiante'], 'seccion' => $fila['id_seccion'],
                'detalle' => $fila['id_detalle'], 'componente' => $fila['id_componente'], 'evaluacion' => $fila['unit'],
                'anterior' => $fila['nota_oficial'], 'nueva' => $fila['value']];
        }
        if ($cambios === []) {
            return;
        }
        $original = base64_decode($revision->original_base64 ?? '', true);
        if (! $original || ! hash_equals($revision->sha256, hash('sha256', $original))) {
            throw ValidationException::withMessages(['archivo' => 'Vuelve a presentar el CSV original para auditar el cambio.']);
        }
        $usuario = DB::table('seguridad.usuario')->where('id_persona', $persona)->where('estado', 'Activo')->value('id_usuario');
        if ($usuario === null) {
            throw ValidationException::withMessages(['revision' => 'La cuenta requiere un usuario institucional activo para registrar notas.']);
        }
        try {
            foreach ($porSeccion as $seccion => $notas) {
                $this->matriculas->guardarNotas($seccion, $notas, $usuario, false);
            }
        } catch (DomainException $error) {
            throw ValidationException::withMessages(['revision' => $error->getMessage()]);
        }
        DB::table('seguimiento_estudiante.auditoria_notas')->insert([
            'id_lote' => $revision->id_lote, 'version' => $revision->version, 'id_persona' => $persona, 'id_cuenta' => $cuenta,
            'responsable' => DB::table('users')->where('id', $cuenta)->value('name'), 'sha256' => $revision->sha256,
            'cambios' => json_encode($cambios, JSON_THROW_ON_ERROR),
        ]);
    }
}
