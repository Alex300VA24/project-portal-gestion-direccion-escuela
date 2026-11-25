<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $module }} · Portal Gestión Dirección</title>
    <link rel="icon" type="image/png" href="{{ asset('img/logo-informatica.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net"><link href="https://fonts.bunny.net/css?family=fira-code:500,600|fira-sans:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="quality-gateway-body">
    <main class="quality-gateway">
        <a class="quality-gateway-brand" href="{{ url('/') }}"><img class="quality-gateway-logo" src="{{ asset('img/logo-informatica.png') }}" alt=""> Portal Gestión Dirección</a>
        <div>
            <p class="quality-route">/gestion-matriculas</p>
            <h1>{{ $module }}</h1>
            <p>Seguimiento de los estudiantes que llevan un curso por segunda o tercera vez, con su bitácora, alertas y reportes; registro de notas por sección y consulta de notas para el alumno. Usa el esquema <code>{{ $schema }}</code> del portal.</p>
            @auth
                <a href="{{ route('gestion-matriculas.entrada') }}">Entrar a mi panel <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
                <a href="{{ route('dashboard') }}">Volver al portal <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
            @else
                <a href="{{ route('login') }}">Iniciar sesión <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
            @endauth
            @isset($creating)
                <p>Formulario base de creación.</p>
            @endisset
        </div>
    </main>
</body>
</html>
