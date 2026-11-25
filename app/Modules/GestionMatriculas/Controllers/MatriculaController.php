<?php

namespace App\Modules\GestionMatriculas\Controllers;

use App\Shared\Controllers\ModuleController;

/** Portada pública del módulo y su descripción JSON. Cada rol trabaja desde su propio panel. */
final class MatriculaController extends ModuleController
{
    protected const MODULE = 'Matricular no Regular';

    protected const SCHEMA = 'gestion_matriculas';

    protected const VIEW = 'modules.gestion-matriculas.index';
}
