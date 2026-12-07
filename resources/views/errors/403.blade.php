@php
    // Se muestra el motivo que dio la aplicación; los mensajes genéricos del framework (en inglés) no.
    $motivo = isset($exception) && ! $exception instanceof \Spatie\Permission\Exceptions\UnauthorizedException
        ? $exception->getMessage() : '';
    if (in_array($motivo, ['Forbidden', 'This action is unauthorized.'], true)) {
        $motivo = '';
    }
@endphp
@include('errors.layout', [
    'code' => 403,
    'title' => 'No tienes acceso',
    'message' => $motivo ?: 'Tu cuenta no está autorizada para ver esta página. Si crees que es un error, consulta con la Dirección de Escuela.',
])
