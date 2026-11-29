{{--
    Fondo compartido por el acceso y la pantalla de carga: el edificio de la Escuela, la ola
    inferior con la afiliación y el borde curvo dorado. El contenedor debe llevar la clase «escena».
--}}
<div class="escena-foto">
    <img src="{{ asset(config('portal.images.acceso')) }}" alt="" width="1672" height="941">
</div>
<svg class="escena-ola" viewBox="0 0 800 120" preserveAspectRatio="none" aria-hidden="true" focusable="false">
    <path class="escena-ola-fondo" d="M0 30C150 5 260 90 450 84C620 78 700 40 800 62V120H0Z"/>
    <path class="escena-ola-filo" d="M0 30C150 5 260 90 450 84C620 78 700 40 800 62"/>
</svg>
<p class="escena-pie">{{ config('portal.institution') }} · Facultad de Ingeniería</p>
<x-curva />
