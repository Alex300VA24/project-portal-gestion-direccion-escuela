@include('errors.layout', [
    'code' => 429,
    'title' => 'Demasiadas solicitudes',
    'message' => 'Hiciste muchos intentos en poco tiempo. Espera un momento y vuelve a intentarlo.',
])
