<?php

namespace App\Modules\GestionMatriculas\Controllers;

use App\Modules\GestionMatriculas\Support\Paneles;
use App\Shared\Controllers\ModuleController;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Portada pública del módulo y su descripción JSON. Cada rol trabaja desde su propio panel. */
final class MatriculaController extends ModuleController
{
    protected const MODULE = 'Matricular no Regular';

    protected const SCHEMA = 'gestion_matriculas';

    protected const VIEW = 'modules.gestion-matriculas.index';

    public function webIndex(Request $request): View|RedirectResponse
    {
        $usuario = $request->user();

        if ($usuario && (! $usuario instanceof MustVerifyEmail || $usuario->hasVerifiedEmail())) {
            $ruta = Paneles::rutaPara($usuario);

            if ($ruta) {
                return redirect()->route($ruta);
            }
        }

        return $this->index();
    }
}
