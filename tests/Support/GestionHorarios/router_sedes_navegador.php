<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;

if (is_file(__DIR__.'/../../../public'.parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}
require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || ! str_starts_with((string) getenv('DB_DATABASE'), 'horarios_sedes_test_')) {
    throw new RuntimeException('Requiere una base aislada de sedes.');
}
$app->make(Vite::class)->useHotFile(sys_get_temp_dir().'/horarios-sedes-sin-hot');
$app->handleRequest(Request::capture());
