<?php

use App\Modules\InvestigacionFormativa\Providers\InvestigacionFormativaServiceProvider;
use App\Modules\PreMatricula\Providers\DemandaHorariosServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\ModulesServiceProvider;

return [
    AppServiceProvider::class,
    ModulesServiceProvider::class,
    InvestigacionFormativaServiceProvider::class,
    DemandaHorariosServiceProvider::class,
];
