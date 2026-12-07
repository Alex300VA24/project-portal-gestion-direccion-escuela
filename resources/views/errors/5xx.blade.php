@include('errors.layout', [
    'code' => $exception->getStatusCode(),
    'title' => 'Error del servidor',
    'message' => 'Algo falló de nuestro lado. Inténtalo de nuevo en unos minutos.',
])
