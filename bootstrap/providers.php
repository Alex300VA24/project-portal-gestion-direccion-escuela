<?php

use App\Modules\Bienestar\Providers\BienestarServiceProvider;
use App\Modules\InvestigacionFormativa\Providers\InvestigacionFormativaServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\IntegracionBienestarServiceProvider;
use App\Providers\IntegracionHorariosServiceProvider;
use App\Providers\IntegracionMatriculasServiceProvider;
use App\Providers\ModulesServiceProvider;

return [
    AppServiceProvider::class,
    ModulesServiceProvider::class,
    InvestigacionFormativaServiceProvider::class,
    IntegracionHorariosServiceProvider::class,
    BienestarServiceProvider::class,
    IntegracionBienestarServiceProvider::class,
    IntegracionMatriculasServiceProvider::class,
];
