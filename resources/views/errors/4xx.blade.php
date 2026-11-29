@include('errors.layout', [
    'code' => $exception->getStatusCode(),
    'title' => 'No se pudo completar la solicitud',
    'message' => 'Revisa la dirección o vuelve al inicio.',
])
