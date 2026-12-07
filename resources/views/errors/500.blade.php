@include('errors.layout', [
    'code' => 500,
    'title' => 'Error del servidor',
    'message' => 'Algo falló de nuestro lado. Inténtalo de nuevo en unos minutos.',
])
