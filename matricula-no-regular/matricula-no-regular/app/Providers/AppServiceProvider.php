<?php

namespace App\Providers;

use App\Services\DataStore;
use Carbon\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DataStore::class, fn () => new DataStore);
    }

    public function boot(): void
    {
        Carbon::setLocale('es');
        setlocale(LC_TIME, 'es_PE.UTF-8', 'es_ES.UTF-8', 'es');

        View::share('estadoCls', ['Riesgo alto' => 'alto', 'En seguimiento' => 'seg', 'Sin contacto' => 'sin', 'Regularizado' => 'reg']);

        View::composer('pages.*', fn ($view) => $view->with('cfg', app(DataStore::class)->settings()));

        View::composer('layouts.app', function ($view) {
            $store = app(DataStore::class);
            $alerts = $store->alerts();
            $view->with([
                'cfg' => $store->settings(),
                'alertas' => $alerts,
                'alertasAltas' => count(array_filter($alerts, fn ($a) => $a['prioridad'] === 'alta')),
            ]);
        });
    }
}
